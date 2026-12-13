<?php

namespace App\Filament\Admin\Resources\LekukaReceipts\Pages;

use App\Filament\Admin\Resources\LekukaReceipts\LekukaReceiptResource;
use App\Models\LekukaReceipt;
use App\Services\Lekuka\ReceiptService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Throwable;

class ViewLekukaReceipt extends ViewRecord
{
    protected static string $resource = LekukaReceiptResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('retryPendingReceipt')
                ->label('Retry pending receipt')
                ->icon('heroicon-o-arrow-path')
                ->color('warning')
                ->visible(fn (LekukaReceipt $record): bool =>
                    $record->status === 'PENDING'
                )
                ->requiresConfirmation()
                ->modalHeading('Retry pending receipt')
                ->modalDescription(
                    'This will retry the stored receipt payload using its existing fiscal numbers. ' .
                    'Do not proceed if the receipt may already have been accepted by Lekuka.'
                )
                ->action(function (
                    LekukaReceipt $record,
                    ReceiptService $receiptService
                ): void {
                    try {
                        $record->refresh();

                        if ($record->status !== 'PENDING') {
                            Notification::make()
                                ->warning()
                                ->title('Receipt is no longer pending')
                                ->body('Refresh the receipt and review its current status.')
                                ->send();

                            return;
                        }

                        $device = $record->device;

                        if (! $device) {
                            throw new \RuntimeException(
                                'The receipt has no associated Lekuka device.'
                            );
                        }

                        $receiptService->retry(
                            receipt: $record,
                            device: $device,
                        );

                        $this->record->refresh();

                        Notification::make()
                            ->success()
                            ->title('Retry completed')
                            ->body('Review the updated receipt status and response.')
                            ->send();
                    } catch (Throwable $e) {
                        report($e);

                        Notification::make()
                            ->danger()
                            ->title('Receipt retry failed')
                            ->body($e->getMessage())
                            ->send();
                    }
                }),
        ];
    }
}