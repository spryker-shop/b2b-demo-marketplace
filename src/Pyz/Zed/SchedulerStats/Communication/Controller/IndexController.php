<?php

/**
 * This file is part of the Spryker Commerce OS.
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types = 1);

namespace Pyz\Zed\SchedulerStats\Communication\Controller;

use Spryker\Zed\Kernel\Communication\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;

/**
 * ptest: Back Office page with the scheduler execution stats.
 *
 * @method \Pyz\Zed\SchedulerStats\Communication\SchedulerStatsCommunicationFactory getFactory()
 */
class IndexController extends AbstractController
{
    /**
     * @var array<string, int>
     */
    protected const array WINDOWS = ['1h' => 3600, '6h' => 21600, '24h' => 86400, '48h' => 172800];

    protected const string DEFAULT_WINDOW = '24h';

    protected const int RECENT_LIMIT = 100;

    /**
     * @return array<string, mixed>
     */
    public function indexAction(Request $request): array
    {
        $window = (string)$request->query->get('window', static::DEFAULT_WINDOW);
        if (!isset(static::WINDOWS[$window])) {
            $window = static::DEFAULT_WINDOW;
        }
        $job = trim((string)$request->query->get('job', '')) ?: null;

        $overview = $this->getFactory()->getSchedulerStatsClient()->getOverview(static::WINDOWS[$window], $job, static::RECENT_LIMIT);

        return $this->viewResponse([
            'overview' => $overview,
            'totals' => $this->buildTotals($overview),
            'chart' => $this->buildChart($overview['hourly']),
            'windows' => array_keys(static::WINDOWS),
            'window' => $window,
            'selectedJob' => $job,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function executionAction(Request $request): array
    {
        $id = (string)$request->query->get('id', '');
        $execution = $id === '' ? null : $this->getFactory()->getSchedulerStatsClient()->findExecution($id);

        return $this->viewResponse([
            'id' => $id,
            'execution' => $execution,
        ]);
    }

    /**
     * @param array<string, mixed> $overview
     *
     * @return array<string, mixed>
     */
    protected function buildTotals(array $overview): array
    {
        $summary = $overview['summary'];
        $busyMs = array_sum(array_column($summary, 'totalMs'));

        return [
            'runs' => array_sum(array_column($summary, 'runs')),
            'errors' => array_sum(array_column($summary, 'errors')),
            'skips' => array_sum(array_column($summary, 'skips')),
            'busyMs' => $busyMs,
            // Average number of executions running at the same time over the window.
            'concurrency' => round($busyMs / ($overview['windowSeconds'] * 1000), 2),
            'running' => count($overview['running']),
        ];
    }

    /**
     * @param array<int, array<string, mixed>> $hourly
     *
     * @return array<string, mixed>
     */
    protected function buildChart(array $hourly): array
    {
        $maxRuns = max([1, ...array_map(static fn (array $hour): int => $hour['n'] + $hour['skip'], $hourly)]);
        $maxBusyMinutes = max([1, ...array_map(static fn (array $hour): float => $hour['ms'] / 60000, $hourly)]);

        return [
            'bars' => count($hourly),
            'maxRuns' => $maxRuns,
            'maxBusyMinutes' => (int)ceil($maxBusyMinutes),
        ];
    }
}
