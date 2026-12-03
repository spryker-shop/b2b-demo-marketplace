<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Client\SymfonyScheduler\MessageHandler;

use DateTimeImmutable;
use DateTimeInterface;
use Generated\Shared\Transfer\SchedulerJobStatusTransfer;
use Monolog\Logger;
use Pyz\Client\SchedulerStats\SchedulerStatsClientInterface;
use Spryker\Client\SymfonyScheduler\Message\CommandMessageInterface;
use Spryker\Client\SymfonyScheduler\Message\SyncCommandMessage;
use Spryker\Client\SymfonyScheduler\MessageHandler\CommandHandler;
use Spryker\Client\SymfonyScheduler\Reader\JobStateReaderInterface;
use Spryker\Client\SymfonyScheduler\Writer\JobStatusWriterInterface;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * ptest: gives every scheduler execution an id and records it in the scheduler stats.
 *
 * - The id is in the "Scheduler job executed." log line (`executionId`) and in the child process
 *   environment as `SCHEDULER_EXECUTION_ID`.
 * - Start, end, duration, exit code, peak memory, queue wait and the output tail go to the stats storage.
 */
class StatsRecordingCommandHandler extends CommandHandler
{
    public const string ENV_EXECUTION_ID = 'SCHEDULER_EXECUTION_ID';

    protected const string LOG_KEY_EXECUTION_ID = 'executionId';

    protected const string LOG_KEY_DURATION_MS = 'durationMs';

    protected const string ORIGIN_SYNC = 'sync';

    /**
     * @var array<string, scalar|null>|null
     */
    protected ?array $currentExecution = null;

    protected ?string $nextTriggeredAt = null;

    protected ?string $nextOrigin = null;

    public function __construct(
        JobStatusWriterInterface $jobStatusWriter,
        JobStateReaderInterface $jobStateReader,
        protected SchedulerStatsClientInterface $schedulerStatsClient,
        protected int $maxOutputBytes = 32768
    ) {
        parent::__construct($jobStatusWriter, $jobStateReader);
    }

    /**
     * Called by the locking handler right before it delegates, to carry the queue time and origin
     * that the plain command message does not have.
     */
    public function setNextTrigger(?string $triggeredAt, ?string $origin): void
    {
        $this->nextTriggeredAt = $triggeredAt;
        $this->nextOrigin = $origin;
    }

    public function __invoke(CommandMessageInterface $commandMessage): ?string
    {
        try {
            return parent::__invoke($commandMessage);
        } catch (Throwable $exception) {
            $this->finishExecution(null, 0, 'Exception: ' . $exception->getMessage() . PHP_EOL . implode('', $this->output));

            throw $exception;
        } finally {
            $this->output = [];
            $this->currentExecution = null;
            $this->nextTriggeredAt = null;
            $this->nextOrigin = null;
            $this->exportExecutionId(null);
        }
    }

    /**
     * Symfony Process passes only the variables that are also in $_SERVER, so both are set.
     */
    protected function exportExecutionId(?string $executionId): void
    {
        if ($executionId === null) {
            putenv(static::ENV_EXECUTION_ID);
            unset($_SERVER[static::ENV_EXECUTION_ID], $_ENV[static::ENV_EXECUTION_ID]);

            return;
        }

        putenv(static::ENV_EXECUTION_ID . '=' . $executionId);
        $_SERVER[static::ENV_EXECUTION_ID] = $executionId;
    }

    /**
     * Runs after the disabled-job check and before the process starts, so it is the start of a real execution.
     */
    protected function createRunningJobStatusTransfer(
        CommandMessageInterface $commandMessage,
        DateTimeImmutable $startedAt
    ): SchedulerJobStatusTransfer {
        $executionId = $this->generateExecutionId($startedAt);
        $this->exportExecutionId($executionId);

        $startedAtFloat = (float)$startedAt->format('U.u');
        $triggeredAt = $this->nextTriggeredAt !== null ? strtotime($this->nextTriggeredAt) : false;

        $this->currentExecution = [
            'id' => $executionId,
            'job' => (string)$commandMessage->getName(),
            'command' => (string)$commandMessage->getCommand(),
            'origin' => $this->nextOrigin ?? ($commandMessage instanceof SyncCommandMessage ? static::ORIGIN_SYNC : ''),
            'worker' => $this->getWorkerName(),
            'container' => (string)(getenv('HOSTNAME') ?: gethostname()),
            'status' => 'running',
            'startedAt' => sprintf('%.3F', $startedAtFloat),
            'triggeredAt' => $this->nextTriggeredAt ?? '',
            'waitMs' => $triggeredAt !== false ? (string)max(0, (int)round(($startedAtFloat - $triggeredAt) * 1000)) : '',
        ];
        $this->schedulerStatsClient->saveStartedExecution($this->currentExecution);

        return parent::createRunningJobStatusTransfer($commandMessage, $startedAt);
    }

    /**
     * Records the execution, then writes the parent's log line plus the execution id and the duration.
     */
    protected function logExecution(
        CommandMessageInterface $commandMessage,
        Process $process,
        DateTimeImmutable $startedAt,
        DateTimeImmutable $finishedAt,
        int $peakMemoryBytes
    ): void {
        $durationMs = (int)round(((float)$finishedAt->format('U.u') - (float)$startedAt->format('U.u')) * 1000);
        $output = implode('', $this->output);
        $executionId = $this->currentExecution['id'] ?? null;

        // Recorded first: the stats write never throws, the log call may.
        $this->finishExecution($process->getExitCode(), $peakMemoryBytes, $output, $finishedAt);

        $this->getLogger()->log($process->isSuccessful() ? Logger::INFO : Logger::ERROR, static::LOG_MESSAGE, [
            static::LOG_KEY_EXECUTION_ID => $executionId,
            static::LOG_KEY_NAME => $commandMessage->getName(),
            static::LOG_KEY_COMMAND => $commandMessage->getCommand(),
            static::LOG_KEY_EXIT_CODE => $process->getExitCode(),
            static::LOG_KEY_STARTED_AT => $startedAt->format(DateTimeInterface::ATOM),
            static::LOG_KEY_FINISHED_AT => $finishedAt->format(DateTimeInterface::ATOM),
            static::LOG_KEY_DURATION_MS => $durationMs,
            static::LOG_KEY_PEAK_MEMORY_BYTES => $peakMemoryBytes,
            static::LOG_KEY_OUTPUT => $output,
        ]);
    }

    protected function finishExecution(?int $exitCode, int $peakMemoryBytes, string $output, ?DateTimeImmutable $finishedAt = null): void
    {
        if ($this->currentExecution === null) {
            return;
        }

        $finishedAtFloat = (float)($finishedAt ?? new DateTimeImmutable())->format('U.u');

        $this->schedulerStatsClient->saveFinishedExecution(array_merge($this->currentExecution, [
            'status' => $exitCode === 0 ? 'success' : 'error',
            'exitCode' => $exitCode === null ? '' : (string)$exitCode,
            'finishedAt' => sprintf('%.3F', $finishedAtFloat),
            'durationMs' => (string)max(0, (int)round(($finishedAtFloat - (float)$this->currentExecution['startedAt']) * 1000)),
            'peakMemoryBytes' => (string)$peakMemoryBytes,
            'outputBytes' => (string)strlen($output),
            'output' => $this->truncateOutput($output),
        ]));
        $this->currentExecution = null;
    }

    /**
     * Keeps the head and the tail: the head has the start-up errors, the tail has the result.
     */
    protected function truncateOutput(string $output): string
    {
        if (strlen($output) <= $this->maxOutputBytes) {
            return $output;
        }

        $headBytes = intdiv($this->maxOutputBytes, 4);
        $tailBytes = $this->maxOutputBytes - $headBytes;

        return substr($output, 0, $headBytes)
            . sprintf("\n... [%d bytes cut] ...\n", strlen($output) - $this->maxOutputBytes)
            . substr($output, -$tailBytes);
    }

    /**
     * Sortable and short: UTC start time plus 6 random hex chars, e.g. 261203-154501-a1b2c3.
     */
    protected function generateExecutionId(DateTimeImmutable $startedAt): string
    {
        return gmdate('ymd-His', (int)$startedAt->format('U')) . '-' . bin2hex(random_bytes(3));
    }
}
