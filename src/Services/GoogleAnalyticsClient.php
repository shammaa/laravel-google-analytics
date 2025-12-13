<?php

declare(strict_types=1);

namespace Shammaa\LaravelGoogleAnalytics\Services;

use Google\Client;
use Google\Service\AnalyticsData;
use Google\Service\AnalyticsReporting;
use Google\Service\AnalyticsData\RunReportRequest;
use Google\Service\AnalyticsData\RunRealtimeReportRequest;
use Google\Service\AnalyticsData\DateRange;
use Google\Service\AnalyticsData\Dimension;
use Google\Service\AnalyticsData\Metric;
use Illuminate\Support\Facades\Log;
use Shammaa\LaravelGoogleAnalytics\Exceptions\InvalidCredentialsException;
use Shammaa\LaravelGoogleAnalytics\Exceptions\AnalyticsApiException;

class GoogleAnalyticsClient
{
    protected Client $client;
    protected ?AnalyticsData $analyticsData = null;
    protected string $propertyId;
    protected int $timeout;
    protected int $retryAttempts;

    public function __construct(
        ?string $propertyId = null,
        ?string $credentialsPath = null,
        ?string $credentialsJson = null
    ) {
        $this->propertyId = $propertyId ?? config('analytics.property_id', '');
        $this->timeout = (int) config('analytics.api.timeout', 10);
        $this->retryAttempts = (int) config('analytics.api.retry_attempts', 3);

        if (empty($this->propertyId)) {
            throw new \InvalidArgumentException('Google Analytics Property ID is required');
        }

        // Normalize property ID (remove 'properties/' prefix if present)
        if (str_starts_with($this->propertyId, 'properties/')) {
            $this->propertyId = str_replace('properties/', '', $this->propertyId);
        }

        $this->initializeClient($credentialsPath, $credentialsJson);
    }

    /**
     * Initialize Google API client.
     */
    protected function initializeClient(?string $credentialsPath, ?string $credentialsJson): void
    {
        try {
            $this->client = new Client();
            $this->client->setApplicationName('Laravel Google Analytics');
            $this->client->setScopes([
                'https://www.googleapis.com/auth/analytics.readonly',
            ]);
            $this->client->setAccessType('offline');
            $this->client->setHttpClientOptions([
                'timeout' => $this->timeout,
            ]);

            // Set credentials
            if ($credentialsJson) {
                $credentials = json_decode(base64_decode($credentialsJson), true);
                if ($credentials) {
                    $this->client->setAuthConfig($credentials);
                }
            } elseif ($credentialsPath && file_exists($credentialsPath)) {
                $this->client->setAuthConfig($credentialsPath);
            } else {
                throw InvalidCredentialsException::notFound();
            }

            $this->analyticsData = new AnalyticsData($this->client);
        } catch (\Exception $e) {
            Log::error('Failed to initialize Google Analytics client', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }

    /**
     * Get property ID.
     */
    public function getPropertyId(): string
    {
        return $this->propertyId;
    }

    /**
     * Get Analytics Data service.
     */
    public function getAnalyticsData(): AnalyticsData
    {
        if (!$this->analyticsData) {
            throw new \RuntimeException('Google Analytics client not initialized');
        }

        return $this->analyticsData;
    }

    /**
     * Run report query.
     */
    public function runReport(array $dimensions = [], array $metrics = [], ?string $startDate = null, ?string $endDate = null, array $options = []): array
    {
        return $this->runQuery(function () use ($dimensions, $metrics, $startDate, $endDate) {
            $analyticsData = $this->getAnalyticsData();
            
            $request = new RunReportRequest();
            $request->setProperty('properties/' . $this->propertyId);
            
            // Set date range
            if ($startDate && $endDate) {
                $dateRange = new DateRange();
                $dateRange->setStartDate($startDate);
                $dateRange->setEndDate($endDate);
                $request->setDateRanges([$dateRange]);
            }
            
            // Set dimensions
            if (!empty($dimensions)) {
                $dimensionObjects = array_map(function ($dimension) {
                    $dim = new Dimension();
                    $dim->setName($dimension);
                    return $dim;
                }, $dimensions);
                $request->setDimensions($dimensionObjects);
            }
            
            // Set metrics
            if (!empty($metrics)) {
                $metricObjects = array_map(function ($metric) {
                    $met = new Metric();
                    $met->setName($metric);
                    return $met;
                }, $metrics);
                $request->setMetrics($metricObjects);
            }
            
            // Set limit if provided
            if (isset($options['limit'])) {
                $request->setLimit($options['limit']);
            }
            
            $response = $analyticsData->properties->runReport(
                'properties/' . $this->propertyId,
                $request
            );
            
            return $this->parseReportResponse($response);
        });
    }

    /**
     * Run real-time report query.
     */
    public function runRealtimeReport(array $dimensions = [], array $metrics = []): array
    {
        return $this->runQuery(function () use ($dimensions, $metrics) {
            $analyticsData = $this->getAnalyticsData();
            
            $request = new RunRealtimeReportRequest();
            $request->setProperty('properties/' . $this->propertyId);
            
            // Set dimensions
            if (!empty($dimensions)) {
                $dimensionObjects = array_map(function ($dimension) {
                    $dim = new Dimension();
                    $dim->setName($dimension);
                    return $dim;
                }, $dimensions);
                $request->setDimensions($dimensionObjects);
            }
            
            // Set metrics
            if (!empty($metrics)) {
                $metricObjects = array_map(function ($metric) {
                    $met = new Metric();
                    $met->setName($metric);
                    return $met;
                }, $metrics);
                $request->setMetrics($metricObjects);
            }
            
            $response = $analyticsData->properties->runRealtimeReport(
                'properties/' . $this->propertyId,
                $request
            );
            
            return $this->parseReportResponse($response);
        });
    }

    /**
     * Parse report response to array.
     */
    protected function parseReportResponse($response): array
    {
        $result = [];
        
        // Check if response has rows
        if (!$response || !method_exists($response, 'getRows')) {
            return $result;
        }
        
        $rows = $response->getRows();
        if (!$rows) {
            return $result;
        }
        
        foreach ($rows as $row) {
            $rowData = [];
            
            // Dimensions
            $dimensionValues = $row->getDimensionValues();
            if ($dimensionValues) {
                foreach ($dimensionValues as $dimensionValue) {
                    $rowData['dimensions'][] = $dimensionValue->getValue();
                }
            } else {
                $rowData['dimensions'] = [];
            }
            
            // Metrics
            $metricValues = $row->getMetricValues();
            if ($metricValues) {
                foreach ($metricValues as $metricValue) {
                    $rowData['metrics'][] = $metricValue->getValue();
                }
            } else {
                $rowData['metrics'] = [];
            }
            
            $result[] = $rowData;
        }
        
        return $result;
    }

    /**
     * Run query with retry logic.
     */
    public function runQuery(callable $query, int $attempt = 1)
    {
        try {
            return $query();
        } catch (\Exception $e) {
            if ($attempt < $this->retryAttempts) {
                Log::warning('Google Analytics API query failed, retrying...', [
                    'attempt' => $attempt,
                    'error' => $e->getMessage(),
                ]);

                sleep(1 * $attempt); // Exponential backoff

                return $this->runQuery($query, $attempt + 1);
            }

            Log::error('Google Analytics API query failed after retries', [
                'attempts' => $this->retryAttempts,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            throw AnalyticsApiException::apiError($e->getMessage(), $e->getCode());
        }
    }
}

