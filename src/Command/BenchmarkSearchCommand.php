<?php
declare(strict_types=1);

namespace App\Command;

use App\Service\ProductSearchCriteria;
use App\Service\ProductSearchService;
use Cake\Cache\Cache;
use Cake\Command\Command;
use Cake\Console\Arguments;
use Cake\Console\ConsoleIo;

class BenchmarkSearchCommand extends Command
{
    private const HIT_RUNS = 100;
    private const MISS_RUNS = 10;

    public function __construct(private readonly ProductSearchService $search)
    {
        parent::__construct();
    }

    public static function getDescription(): string
    {
        return 'Benchmarks the product search service with and without cache.';
    }

    public function execute(Arguments $args, ConsoleIo $io): int
    {
        $criteria = new ProductSearchCriteria(term: 'drill');

        // Warm-up: load classes and open connections so they are not measured.
        $this->search->search(new ProductSearchCriteria(term: 'warmup'));
        Cache::clear('catalog_search');

        $missesMs = [];
        for ($i = 0; $i < self::MISS_RUNS; $i++) {
            Cache::clear('catalog_search');
            $missesMs[] = $this->measure(fn () => $this->search->search($criteria));
        }
        sort($missesMs);
        $missMs = $missesMs[intdiv(self::MISS_RUNS, 2)];

        $hitsMs = [];
        for ($i = 0; $i < self::HIT_RUNS; $i++) {
            $hitsMs[] = $this->measure(fn () => $this->search->search($criteria));
        }
        sort($hitsMs);

        $io->out(sprintf('Cache miss: %.2f ms', $missMs));
        $io->out(sprintf('Cache hit (median of %d): %.2f ms', self::HIT_RUNS, $hitsMs[intdiv(self::HIT_RUNS, 2)]));

        return static::CODE_SUCCESS;
    }

    private function measure(callable $operation): float
    {
        $start = hrtime(true);
        $operation();

        return (hrtime(true) - $start) / 1e6;
    }

}

