<?php
declare(strict_types=1);

namespace App\Controller;

use App\Service\StockReportService;

class ReportsController extends AppController
{
    public function lowStock(StockReportService $reports): void
    {
        $this->set('data', $reports->lowStockByCategory());
        $this->viewBuilder()
            ->setClassName('Json')
            ->setOption('serialize', ['data']);
    }
}
