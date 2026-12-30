<?php
declare(strict_types=1);

namespace App\Command;

use App\Service\ProductSearchCriteria;
use App\Service\ProductSearchService;
use App\Service\StockReportService;
use Cake\Cache\Cache;
use Cake\Command\Command;
use Cake\Console\Arguments;
use Cake\Console\ConsoleIo;

/**
 * Measures cached services warm, without HTTP or framework boot costs.
 * Clears their caches while measuring.
 */
class BenchmarkCacheCommand extends Command
{
    private const MISS_RUNS = 10;
    private const HIT_RUNS = 100;

    public function __construct(
        private readonly ProductSearchService $search,
        private readonly StockReportService   $reports,
    )
    {
        parent::__construct();
    }

    public static function getDescription(): string
    {
        return 'Benchmarks cached services with a cold (miss) and warm (hit) cache.';
    }

    public function execute(Arguments $args, ConsoleIo $io): int
    {
        $criteria = new ProductSearchCriteria(term: 'drill');

        // Warm-up: load classes and open connections so they are not measured.
        $this->search->search(new ProductSearchCriteria(term: 'warmup'));
        $this->reports->lowStockByCategory();

        $this->benchmark($io, 'Search (q=drill)', 'catalog_search', fn() => $this->search->search($criteria));
        $this->benchmark($io, 'Low-stock report', 'catalog_reports', fn() => $this->reports->lowStockByCategory());

        return static::CODE_SUCCESS;
    }

    private function benchmark(ConsoleIo $io, string $label, string $cacheConfig, callable $operation): void
    {
        $missMs = $this->medianMs(self::MISS_RUNS, $operation, fn() => Cache::clear($cacheConfig));
        $hitMs = $this->medianMs(self::HIT_RUNS, $operation);

        $io->out(sprintf(
            '%s: miss %.2f ms (median of %d), hit %.2f ms (median of %d)',
            $label,
            $missMs,
            self::MISS_RUNS,
            $hitMs,
            self::HIT_RUNS,
        ));
    }

    private function medianMs(int $runs, callable $operation, ?callable $beforeEach = null): float
    {
        $timesMs = [];
        for ($i = 0; $i < $runs; $i++) {
            if ($beforeEach !== null) {
                $beforeEach();
            }
            $start = hrtime(true);
            $operation();
            $timesMs[] = (hrtime(true) - $start) / 1e6;
        }
        sort($timesMs);

        return $timesMs[intdiv($runs, 2)];
    }
}
