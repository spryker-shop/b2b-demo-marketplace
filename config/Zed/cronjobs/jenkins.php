<?php

declare(strict_types = 1);

use Pyz\Client\SymfonyScheduler\SymfonySchedulerConfig;

/**
 * Notes:
 *
 * - jobs[]['name'] must not contains spaces or any other characters, that have to be urlencode()'d
 * - jobs[]['role'] default value is 'admin'
 */

//$logger = 'config/Zed/cronjobs/bin/loggable.sh '; // script for jenkins logging
$logger = '';

$isSymfonyMessengerEnabled = require APPLICATION_ROOT_DIR . '/config/Shared/symfony_messenger_enabled.php';

if ($isSymfonyMessengerEnabled) {
    // Symfony Scheduler owns the cron jobs, Jenkins only drives the compiled Symfony Messenger transports.
    $jobs[] = [
        'name' => 'consume-queue',
        'command' => $logger . '$PHP_BIN vendor/bin/console symfonymessenger:consume queue-worker-start --time-limit=1',
        'schedule' => '* * * * *',
        'enable' => true,
    ];
    $jobs[] = [
        'name' => 'consume-other-cron-jobs',
        'command' => $logger . '$PHP_BIN vendor/bin/console symfonymessenger:consume scheduler-jobs'
            . ' --worker-receivers=compiled-cron-scheduler'
            . ' --parallel=3'
            . ' --time-limit=900'
            . ' --exclude-from-group=queue-worker-start',
        'schedule' => '* * * * *',
        'enable' => true,
    ];
} else {
    // Legacy setup: Symfony Scheduler/Messenger is switched off, so Jenkins has to run every cron job itself.
    foreach ((new SymfonySchedulerConfig())->getCronJobs() as $jobName => $cronJob) {
        $jobs[] = [
            'name' => $jobName,
            'command' => $cronJob['command'],
            'schedule' => $cronJob['schedule'],
            'enable' => true,
        ];
    }
}

if (getenv('SPRYKER_CURRENT_REGION')) {
    foreach ($jobs as $job) {
        $job['region'] = getenv('SPRYKER_CURRENT_REGION');
    }
}


function buildCommand(string $jobCommand): string
{
    return implode("\n", [
        'rm -f "${JENKINS_HOME}/jobs/${JOB_NAME}/builds/lastBuild"',
        'ln -s "/media/jenkins/jobs/${JOB_NAME}/builds/${BUILD_NUMBER}" "${JENKINS_HOME}/jobs/${JOB_NAME}/builds/lastBuild"',
        $jobCommand,
    ]);
}

$jobs = array_map(function (array $job): array {
    $job['command'] = buildCommand($job['command']);
    return $job;
}, $jobs);
//
