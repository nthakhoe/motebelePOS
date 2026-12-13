<?php

namespace App\Filament\Admin\Resources\LekukaDevices\Pages;

use App\Filament\Admin\Resources\LekukaDevices\LekukaDeviceResource;
use App\Models\LekukaDevice;
use App\Services\Lekuka\FiscalPeriodService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use App\Services\Lekuka\DeviceService;
use Throwable;

class ViewLekukaDevice extends ViewRecord
{
    protected static string $resource = LekukaDeviceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('refreshFiscalStatus')
                ->label('Refresh fiscal status')
                ->icon('heroicon-o-arrow-path')
                ->color('gray')
                ->action(function (
                    LekukaDevice $record,
                    FiscalPeriodService $fiscalPeriodService,
                ): void {
                    try {
                        $day = $fiscalPeriodService->refresh($record);

                        Notification::make()
                            ->title('Fiscal status refreshed')
                            ->body($day
                                ? "Local fiscal day {$day->fiscal_day_no}: {$day->status}."
                                : 'No fiscal day was returned.')
                            ->success()
                            ->send();

                        $this->refreshFormData([
                            'status',
                            'fiscal_day_no',
                            'closed_at',
                            'response',
                        ]);
                    } catch (Throwable $e) {
                        Notification::make()
                            ->title('Could not refresh fiscal status')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();
                    }
                }),

            Action::make('openFiscalDay')
                ->label('Open fiscal day')
                ->icon('heroicon-o-lock-open')
                ->color('success')
                ->requiresConfirmation()
                ->modalDescription(
                    'The remote Lekuka status will be checked before opening a fiscal day.'
                )
                ->action(function (
                    LekukaDevice $record,
                    FiscalPeriodService $fiscalPeriodService,
                ): void {
                    try {
                        $status = $fiscalPeriodService->status($record);
                        $remoteStatus = $status['fiscalDayStatus'] ?? null;

                        if ($remoteStatus === 'FiscalDayOpened') {
                            $day = $fiscalPeriodService->sync($record, $status);

                            Notification::make()
                                ->title('Fiscal day is already open')
                                ->body("Fiscal day {$day->fiscal_day_no} was synchronized.")
                                ->warning()
                                ->send();

                            return;
                        }

                        if ($remoteStatus !== 'FiscalDayClosed') {
                            $fiscalPeriodService->refresh($record);

                            Notification::make()
                                ->title('Fiscal day cannot be opened yet')
                                ->body("Lekuka currently reports: {$remoteStatus}. Refresh and reconcile this status first.")
                                ->warning()
                                ->send();

                            return;
                        }

                        $day = $fiscalPeriodService->open($record);

                        Notification::make()
                            ->title('Fiscal day opened')
                            ->body("Fiscal day {$day->fiscal_day_no} was opened.")
                            ->success()
                            ->send();

                        $this->refreshFormData([
                            'status',
                            'fiscal_day_no',
                            'opened_at',
                            'closed_at',
                            'response',
                        ]);
                    } catch (Throwable $e) {
                        Notification::make()
                            ->title('Could not open fiscal day')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();
                    }
                }),

            Action::make('closeFiscalDay')
                ->label('Close fiscal day')
                ->icon('heroicon-o-lock-closed')
                ->color('danger')
                ->requiresConfirmation()
                ->modalDescription(
                    'This sends a CloseDay request to Lekuka. Closure is asynchronous and must be confirmed by refreshing the status.'
                )
                ->action(function (
                    LekukaDevice $record,
                    FiscalPeriodService $fiscalPeriodService,
                ): void {
                    try {
                        $status = $fiscalPeriodService->status($record);
                        $remoteStatus = $status['fiscalDayStatus'] ?? null;

                        if ($remoteStatus !== 'FiscalDayOpened') {
                            $fiscalPeriodService->refresh($record);

                            Notification::make()
                                ->title('Fiscal day was not closed')
                                ->body("Lekuka currently reports: {$remoteStatus}. No CloseDay request was sent.")
                                ->warning()
                                ->send();

                            return;
                        }

                        // Synchronize the current remote day before calculating counters.
                        $fiscalPeriodService->sync($record, $status);

                        $day = $fiscalPeriodService->close($record);

                        Notification::make()
                            ->title('Fiscal day closure initiated')
                            ->body("Closure was initiated for fiscal day {$day->fiscal_day_no}. Refresh status to confirm completion.")
                            ->success()
                            ->send();

                        $this->refreshFormData([
                            'status',
                            'fiscal_day_no',
                            'closed_at',
                            'response',
                        ]);
                    } catch (Throwable $e) {
                        Notification::make()
                            ->title('Could not initiate fiscal day closure')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();
                    }
                }),

            Action::make('registerDevice')
                ->label('Register device')
                ->icon('heroicon-o-identification')
                ->color('success')
                ->visible(fn (LekukaDevice $record): bool => ! $record->registered)
                ->disabled(fn (LekukaDevice $record): bool =>
                    blank($record->activation_key)
                    || blank($record->serial_number)
                    || blank($record->device_model)
                    || blank($record->device_model_version)
                )
                ->requiresConfirmation()
                ->modalHeading('Register device with Lekuka')
                ->modalDescription(
                    'This will initiate registration with Lekuka and generate and store the device certificate and private key. Continue only if the device details and activation key are correct.'
                )
                ->action(function (
                    LekukaDevice $record,
                    DeviceService $deviceService,
                ): void {
                    try {
                        // Refresh local state to avoid acting on a stale page.
                        $record->refresh();

                        if ($record->registered) {
                            Notification::make()
                                ->title('Device is already registered')
                                ->warning()
                                ->send();

                            return;
                        }

                        $deviceService->register($record);

                        Notification::make()
                            ->title('Device registered successfully')
                            ->body('Lekuka registration completed and the device credentials were saved.')
                            ->success()
                            ->send();

                        $this->record->refresh();
                    } catch (Throwable $e) {
                        report($e);

                        Notification::make()
                            ->title('Device registration failed')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();
                    }
                }),

            EditAction::make(),
        ];
    }
}