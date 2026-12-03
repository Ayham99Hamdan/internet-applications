<?php

namespace App\Http\Controllers\Monitoring;

use Illuminate\Support\Facades\Redis;
use Illuminate\Http\Response;

class MetricsController
{
    public function __invoke(): Response
    {
        $redis = Redis::connection();

        $instances = [];

        foreach ($redis->keys('monitoring:*:requests') as $key) {
            $key = str_replace(
                config('database.redis.options.prefix', ''),
                '',
                $key
            );

            if (preg_match('/monitoring:(.+):requests$/', $key, $matches)) {
                $instances[] = $matches[1];
            }
        }

        $output = '';

        // HTTP metrics
        $output .= "# HELP ecommerce_http_requests_total Total HTTP requests by status and instance.\n";
        $output .= "# TYPE ecommerce_http_requests_total counter\n";

        $output .= "# HELP ecommerce_http_request_duration_ms_sum Total HTTP request duration in milliseconds.\n";
        $output .= "# TYPE ecommerce_http_request_duration_ms_sum counter\n";

        $output .= "# HELP ecommerce_http_request_duration_ms_count Total measured HTTP requests.\n";
        $output .= "# TYPE ecommerce_http_request_duration_ms_count counter\n";

        foreach (array_unique($instances) as $instance) {
            $requests = $redis->hgetall("monitoring:{$instance}:requests");
            $duration = $redis->hgetall("monitoring:{$instance}:duration");

            foreach ($requests as $status => $count) {
                $output .= sprintf(
                    "ecommerce_http_requests_total{instance=\"%s\",status=\"%s\"} %s\n",
                    $instance,
                    $status,
                    $count
                );
            }

            if (isset($duration['sum'])) {
                $output .= sprintf(
                    "ecommerce_http_request_duration_ms_sum{instance=\"%s\"} %s\n",
                    $instance,
                    $duration['sum']
                );
            }

            if (isset($duration['count'])) {
                $output .= sprintf(
                    "ecommerce_http_request_duration_ms_count{instance=\"%s\"} %s\n",
                    $instance,
                    $duration['count']
                );
            }
        }

        // Queue metrics
        $output .= "# HELP ecommerce_queue_jobs_processed_total Total successfully processed jobs by worker.\n";
        $output .= "# TYPE ecommerce_queue_jobs_processed_total counter\n";

        $output .= "# HELP ecommerce_queue_jobs_failed_total Total failed jobs by worker.\n";
        $output .= "# TYPE ecommerce_queue_jobs_failed_total counter\n";

        $output .= "# HELP ecommerce_queue_job_duration_ms_sum Total job execution duration in milliseconds.\n";
        $output .= "# TYPE ecommerce_queue_job_duration_ms_sum counter\n";

        $output .= "# HELP ecommerce_queue_job_duration_ms_count Number of jobs with measured execution duration.\n";
        $output .= "# TYPE ecommerce_queue_job_duration_ms_count counter\n";

        foreach ($redis->keys('monitoring:queue:*:processed') as $key) {
            $key = str_replace(
                config('database.redis.options.prefix', ''),
                '',
                $key
            );

            if (!preg_match('/monitoring:queue:(.+):processed$/', $key, $matches)) {
                continue;
            }

            $worker = $matches[1];

            $processed = $redis->get($key) ?: 0;
            $failed = $redis->get("monitoring:queue:{$worker}:failed") ?: 0;
            $duration = $redis->hgetall("monitoring:queue:{$worker}:duration");

            $output .= sprintf(
                "ecommerce_queue_jobs_processed_total{worker=\"%s\"} %s\n",
                $worker,
                $processed
            );

            $output .= sprintf(
                "ecommerce_queue_jobs_failed_total{worker=\"%s\"} %s\n",
                $worker,
                $failed
            );

            if (isset($duration['sum'])) {
                $output .= sprintf(
                    "ecommerce_queue_job_duration_ms_sum{worker=\"%s\"} %s\n",
                    $worker,
                    $duration['sum']
                );
            }

            if (isset($duration['count'])) {
                $output .= sprintf(
                    "ecommerce_queue_job_duration_ms_count{worker=\"%s\"} %s\n",
                    $worker,
                    $duration['count']
                );
            }
        }

        return response($output, 200, [
            'Content-Type' => 'text/plain; version=0.0.4; charset=utf-8',
        ]);
    }
}
