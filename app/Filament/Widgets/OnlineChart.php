<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;

class OnlineChart extends ChartWidget
{
    protected ?string $heading = 'Online Chart';

    protected function getData(): array
    {
        return [
            //
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
