<?php

namespace App\Filament\Widgets;

use App\Models\GenieacsDevice;
use Filament\Support\Enums\IconPosition;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsDashboard extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $countdevices = GenieacsDevice::count();
        $onlineDevices = GenieacsDevice::where('status', 'ONLINE')->count();
        $offlineDevices = GenieacsDevice::where('status', 'OFFLINE')->count();
        return [
            Stat::make('Total Perangkat', $countdevices. ' Devices')
            ->description('Total terdata')
            ->descriptionIcon('heroicon-m-cpu-chip')
            ->icon('heroicon-m-rectangle-stack')
            ->color('info'),

            Stat::make('Devices Online', $onlineDevices.' Devices')
            ->description('Aktif di jaringan')
            ->descriptionIcon('heroicon-m-check-circle') // Tambah ikon deskripsi
            ->icon('heroicon-m-signal') // Tambah ikon utama di pojok
            ->color('success'), // Membuat teks & grafik jadi HIJAU

            Stat::make('Devices Offline', $offlineDevices.' Devices')
            ->description('Tidak terdeteksi')
            ->descriptionIcon('heroicon-m-x-circle')
            ->icon('heroicon-m-signal-slash')
            ->color('danger'), // Membuat teks & grafik jadi MERAH
            
        ];
    }
}
