<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\PreMadeAccount;
use App\Models\TodoistOperator;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class SystemHealth extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $pendingOrdersCount = Order::where('status', 'pending')->count();
        $oldPending = Order::where('status', 'pending')->where('created_at', '<', now()->subHours(2))->count();
        $stuckProcessing = Order::where('status', 'processing')->where('updated_at', '<', now()->subHours(4))->count();

        $lowStockVariants = ProductVariant::where('is_stock_managed', true)->where('stock_number', '<', 10)->count();

        $expiredAccounts = PreMadeAccount::whereNotNull('expires_at')->where('expires_at', '<', now())->count();
        $depletedVariants = ProductVariant::where('has_pre_made_accounts', true)->whereDoesntHave('availablePreMadeAccounts')->count();
        $busyOperators = TodoistOperator::where('current_task_count', '>=', 5)->count();

        $lastProductSync = Cache::get('last_product_sync', 'Never');
        $lastOperatorSync = Cache::get('last_operator_sync', 'Never');
        $lastOrderProcess = Cache::get('last_order_process', 'Never');
        $pendingOrders = Order::where('status', 'pending')->count();
        $processingOrders = Order::where('status', 'processing')->count();
        $ordersLast24h = Order::where('created_at', '>=', now()->subDay())->count();

        $availableAccounts = PreMadeAccount::available()->count();
        $depletedVariants = ProductVariant::where('has_pre_made_accounts', true)
            ->whereDoesntHave('availablePreMadeAccounts')
            ->count();

        return [
            Stat::make('Pending Orders', $pendingOrders)
                ->description('Awaiting processing')
                ->descriptionIcon('heroicon-m-clock')
                ->color($pendingOrders > 10 ? 'danger' : ($pendingOrders > 5 ? 'warning' : 'success')),

            Stat::make('Processing Orders', $processingOrders)
                ->description('In progress')
                ->descriptionIcon('heroicon-m-arrow-path')
                ->color('info'),

            Stat::make('Orders (24h)', $ordersLast24h)
                ->description('New in last 24h')
                ->descriptionIcon('heroicon-m-sparkles')
                ->color('primary'),

            Stat::make('Available Accounts', $availableAccounts)
                ->description('Pre-made, ready to use')
                ->descriptionIcon('heroicon-m-key')
                ->color($availableAccounts === 0 ? 'danger' : 'success'),

            Stat::make('Depleted Variants', $depletedVariants)
                ->description('Has pre-made, none available')
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color($depletedVariants > 0 ? 'warning' : 'success'),

            Stat::make('Pending Orders', $pendingOrdersCount)
                ->description('Awaiting processing')
                ->descriptionIcon('heroicon-m-clock')
                ->color($pendingOrdersCount > 10 ? 'danger' : ($pendingOrdersCount > 5 ? 'warning' : 'success')),

            Stat::make('Old Pending (>2h)', $oldPending)
                ->description('Need attention')
                ->descriptionIcon('heroicon-m-bell-alert')
                ->color($oldPending > 0 ? 'warning' : 'success'),

            Stat::make('Stuck Processing (>4h)', $stuckProcessing)
                ->description('Investigate delays')
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color($stuckProcessing > 0 ? 'danger' : 'success'),

            Stat::make('Low Stock Items', $lowStockVariants)
                ->description('Variants with < 10 stock')
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color($lowStockVariants > 0 ? 'warning' : 'success'),

            Stat::make('Expired Accounts', $expiredAccounts)
                ->description('Accounts past expiry')
                ->descriptionIcon('heroicon-m-x-circle')
                ->color($expiredAccounts > 0 ? 'danger' : 'success'),

            Stat::make('Depleted Variants', $depletedVariants)
                ->description('Has pre-made, none available')
                ->descriptionIcon('heroicon-m-exclamation-circle')
                ->color($depletedVariants > 0 ? 'warning' : 'success'),

            Stat::make('Overloaded Operators', $busyOperators)
                ->description('Operators with >= 5 tasks')
                ->descriptionIcon('heroicon-m-user-group')
                ->color($busyOperators > 0 ? 'warning' : 'success'),

            Stat::make('Last Product Sync', $lastProductSync)
                ->description('Products from Sazito')
                ->descriptionIcon('heroicon-m-arrow-path')
                ->color($this->getSyncColor($lastProductSync)),

            Stat::make('Last Operator Sync', $lastOperatorSync)
                ->description('Operators from Todoist')
                ->descriptionIcon('heroicon-m-users')
                ->color($this->getSyncColor($lastOperatorSync)),

            Stat::make('Last Order Process', $lastOrderProcess)
                ->description('Order processing job')
                ->descriptionIcon('heroicon-m-shopping-cart')
                ->color($this->getSyncColor($lastOrderProcess)),
        ];
    }

    private function getSyncColor($lastSync): string
    {
        if ($lastSync === 'Never')
            return 'danger';

        $lastSyncTime = Carbon::parse($lastSync);
        $hoursAgo = now()->diffInHours($lastSyncTime);

        if ($hoursAgo > 24)
            return 'danger';
        if ($hoursAgo > 6)
            return 'warning';
        return 'success';
    }
}
