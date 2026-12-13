<?php

namespace App\Filament\Cashier\Resources\Laybies\Pages;

use App\Filament\Cashier\Resources\Laybies\LaybyResource;
use App\Models\PaymentMethod;
use App\Models\Sale;
use App\Services\PaymentService;
use App\Services\LaybyCollectionService;
use App\Services\LaybyCancellationService;
use Filament\Forms\Components\Textarea;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Illuminate\Database\Eloquent\Builder;
use Filament\Schemas\Components\Utilities\Get;
use App\Services\LaybyRefundService;
use Throwable;

class ViewLayby extends ViewRecord
{
    protected static string $resource = LaybyResource::class;

    public function getTitle(): string
    {
        return 'Lay-by Details';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('recordInstalment')
                ->label('Record Instalment')
                ->icon('heroicon-o-banknotes')
                ->color('success')
                ->visible(fn (): bool =>
                    $this->record->status === 'draft'
                    && $this->record->balance > 0
                )
                ->modalHeading('Record Lay-by Instalment')
                ->modalDescription(
                    'Record a payment against this lay-by. The outstanding balance will be updated automatically.'
                )
                ->form([
                    TextInput::make('outstanding_balance')
                        ->label('Outstanding Balance')
                        ->default(fn () => number_format(
                            $this->record->balance,
                            2,
                            '.',
                            ''
                        ))
                        ->prefix('LSL')
                        ->disabled()
                        ->dehydrated(false),

                    Select::make('payment_method_id')
                        ->label('Payment Method')
                        ->options(fn () => PaymentMethod::query()
                            ->where('is_active', true)
                            ->where(function (Builder $query) {
                                $query
                                    ->whereNull('company_id')
                                    ->orWhere(
                                        'company_id',
                                        auth()->user()->company_id
                                    );
                            })
                            ->orderBy('sort_order')
                            ->pluck('name', 'id')
                            ->all()
                        )
                        ->required()
                        ->searchable()
                        ->live(),

                    TextInput::make('amount_paid')
                        ->label('Instalment Amount')
                        ->numeric()
                        ->prefix('LSL')
                        ->required()
                        ->minValue(0.01)
                        ->maxValue(fn () => $this->record->balance),

                    TextInput::make('amount_received')
                        ->label('Cash Received')
                        ->numeric()
                        ->prefix('LSL')
                        ->minValue(0)
                        ->visible(function (Get $get): bool {
                            return (bool) PaymentMethod::find(
                                $get('payment_method_id')
                            )?->is_cash;
                        }),

                    TextInput::make('reference_number')
                        ->label('Reference Number')
                        ->visible(function (Get $get): bool {
                            return (bool) PaymentMethod::find(
                                $get('payment_method_id')
                            )?->requires_reference;
                        })
                        ->required(function (Get $get): bool {
                            return (bool) PaymentMethod::find(
                                $get('payment_method_id')
                            )?->requires_reference;
                        }),
                ])
                ->action(function (array $data): void {
                    try {
                        $amount = round(
                            (float) $data['amount_paid'],
                            2
                        );

                        if ($amount <= 0 || $amount > $this->record->balance) {
                            throw new \InvalidArgumentException(
                                'The instalment must be greater than zero and cannot exceed the outstanding balance.'
                            );
                        }

                        app(PaymentService::class)->recordInstalment(
                            $this->record,
                            [[
                                'payment_method_id' => (int) $data['payment_method_id'],
                                'amount_paid' => $amount,
                                'amount_received' => filled($data['amount_received'] ?? null)
                                    ? (float) $data['amount_received']
                                    : $amount,
                                'reference_number' => $data['reference_number'] ?? null,
                                'remarks' => 'Lay-by instalment',
                            ]],
                            auth()->user()
                        );

                        $this->record->refresh();

                        Notification::make()
                            ->title('Instalment recorded successfully')
                            ->body(
                                'Outstanding balance: LSL ' .
                                number_format($this->record->balance, 2)
                            )
                            ->success()
                            ->send();

                    } catch (Throwable $e) {
                        report($e);

                        Notification::make()
                            ->title('Unable to record instalment')
                            ->body($e instanceof \InvalidArgumentException
                                ? $e->getMessage()
                                : 'An unexpected error occurred while recording the payment.')
                            ->danger()
                            ->persistent()
                            ->send();
                    }
                }),


            Action::make('collectLayby')
                ->label('Record Collection')
                ->icon('heroicon-o-clipboard-document-check')
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading('Confirm Lay-by Collection')
                ->modalDescription(
                    'Confirm that the customer has received all the goods reserved under this lay-by. This will issue the reserved stock from inventory.'
                )
                ->visible(fn (): bool =>
                    $this->record->sale_type === 'layby'
                    && $this->record->status === 'completed'
                    && $this->record->collected_at === null
                )
                ->action(function (): void {
                    try {
                        app(LaybyCollectionService::class)->collect(
                            $this->record,
                            auth()->user()
                        );

                        $this->record->refresh();

                        Notification::make()
                            ->title('Lay-by collected successfully')
                            ->body('Reserved stock has been issued from inventory.')
                            ->success()
                            ->send();

                    } catch (\Throwable $e) {
                        report($e);

                        Notification::make()
                            ->title('Collection failed')
                            ->body($e instanceof \InvalidArgumentException
                                ? $e->getMessage()
                                : 'An unexpected error occurred while processing collection.')
                            ->danger()
                            ->persistent()
                            ->send();
                    }
                }),


            Action::make('cancelLayby')
                ->label('Cancel Lay-by')
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->visible(fn (): bool =>
                    $this->record->sale_type === 'layby'
                    && in_array($this->record->status, ['draft', 'completed'], true)
                    && $this->record->collected_at === null
                )
                ->requiresConfirmation()
                ->modalHeading('Cancel Lay-by')
                ->modalDescription(
                    'This will release all reserved stock and cancel the lay-by. Payments already received will remain recorded. Any refund must be processed separately.'
                )
                ->modalSubmitActionLabel('Confirm Cancellation')
                ->form([
                    Textarea::make('cancellation_reason')
                        ->label('Reason for Cancellation')
                        ->placeholder('Explain why this lay-by is being cancelled...')
                        ->required()
                        ->minLength(5)
                        ->maxLength(2000)
                        ->rows(4),
                ])
                ->action(function (array $data): void {
                    try {
                        app(LaybyCancellationService::class)->cancel(
                            sale: $this->record,
                            cashier: auth()->user(),
                            reason: $data['cancellation_reason'],
                        );

                        $this->record->refresh();

                        Notification::make()
                            ->title('Lay-by cancelled successfully')
                            ->body(
                                'Reserved stock has been released. Existing payments have not been refunded.'
                            )
                            ->success()
                            ->send();

                    } catch (\Throwable $e) {
                        report($e);

                        Notification::make()
                            ->title('Lay-by cancellation failed')
                            ->body($e instanceof \InvalidArgumentException
                                ? $e->getMessage()
                                : 'An unexpected error occurred while cancelling this lay-by.')
                            ->danger()
                            ->persistent()
                            ->send();
                    }
                }),

        Action::make('processRefund')
            ->label('Process Refund')
            ->icon('heroicon-o-banknotes')
            ->color('warning')
            ->visible(fn (): bool =>
                $this->record->sale_type === 'layby'
                && $this->record->status === 'cancelled'
                && $this->getRemainingRefundableAmount() > 0
            )
            ->modalHeading('Process Lay-by Refund')
            ->modalDescription(fn (): string =>
                'Remaining refundable amount: LSL ' .
                number_format($this->getRemainingRefundableAmount(), 2)
            )
            ->modalWidth('lg')
            ->form([
                TextInput::make('amount')
                    ->label('Refund Amount')
                    ->numeric()
                    ->prefix('LSL')
                    ->required()
                    ->minValue(0.01)
                    ->maxValue(fn () => $this->getRemainingRefundableAmount()),

                Select::make('payment_method_id')
                    ->label('Refund Payment Method')
                    ->options(fn () => PaymentMethod::query()
                        ->where('is_active', true)
                        ->where(function (Builder $query) {
                            $query
                                ->whereNull('company_id')
                                ->orWhere(
                                    'company_id',
                                    auth()->user()->company_id
                                );
                        })
                        ->orderBy('sort_order')
                        ->pluck('name', 'id')
                        ->all()
                    )
                    ->required()
                    ->searchable()
                    ->live(),

                TextInput::make('reference_number')
                    ->label('Transaction Reference')
                    ->visible(fn (Get $get): bool =>
                        (bool) PaymentMethod::find(
                            $get('payment_method_id')
                        )?->requires_reference
                    )
                    ->required(fn (Get $get): bool =>
                        (bool) PaymentMethod::find(
                            $get('payment_method_id')
                        )?->requires_reference
                    ),

                Textarea::make('reason')
                    ->label('Refund Reason')
                    ->required()
                    ->minLength(5)
                    ->maxLength(255)
                    ->rows(3),
            ])
            ->action(function (array $data): void {
                try {
                    $refund = app(LaybyRefundService::class)->process(
                        sale: $this->record,
                        cashier: auth()->user(),
                        paymentMethodId: (int) $data['payment_method_id'],
                        amount: (float) $data['amount'],
                        reason: $data['reason'],
                        referenceNumber: $data['reference_number'] ?? null,
                    );

                    $this->record->refresh();

                    Notification::make()
                        ->title('Refund processed successfully')
                        ->body(
                            'Refund ' . $refund->refund_number .
                            ' recorded for LSL ' .
                            number_format((float) $refund->total_amount, 2)
                        )
                        ->success()
                        ->send();

                } catch (\Throwable $e) {
                    report($e);

                    Notification::make()
                        ->title('Refund processing failed')
                        ->body($e instanceof \InvalidArgumentException
                            ? $e->getMessage()
                            : 'An unexpected error occurred while processing the refund.')
                        ->danger()
                        ->persistent()
                        ->send();
                }
            }),



        ];
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema->schema([

            Section::make('Lay-by Summary')
                ->columns(3)
                ->schema([
                    TextEntry::make('sale_number')
                        ->label('Lay-by Reference')
                        ->weight('bold'),

                    TextEntry::make('created_at')
                        ->label('Date Created')
                        ->dateTime('d M Y H:i'),

                    TextEntry::make('cashier.name')
                        ->label('Created By'),

                    TextEntry::make('total')
                        ->label('Sale Total')
                        ->money('LSL'),

                    TextEntry::make('amount_paid')
                        ->label('Amount Paid')
                        ->money('LSL')
                        ->color('success'),

                    TextEntry::make('balance')
                        ->label('Outstanding Balance')
                        ->money('LSL')
                        ->color(fn (Sale $record): string =>
                            $record->balance > 0 ? 'warning' : 'success'
                        ),

                    TextEntry::make('status')
                        ->label('Status')
                        ->badge()
                        ->formatStateUsing(fn (?string $state): string =>
                            match ($state) {
                                'draft' => 'Active',
                                'completed' => 'Fully Paid',
                                'cancelled' => 'Cancelled',
                                default => ucfirst($state ?? 'Unknown'),
                            }
                        ),

                    TextEntry::make('collected_at')
                        ->label('Collection Date')
                        ->dateTime('d M Y H:i')
                        ->placeholder('Not yet collected'),

                    TextEntry::make('collectedBy.name')
                        ->label('Collected By')
                        ->placeholder('Not yet collected'),

                    TextEntry::make('cancelled_at')
                        ->label('Cancellation Date')
                        ->dateTime('d M Y H:i')
                        ->placeholder('Not cancelled'),

                    TextEntry::make('cancelledBy.name')
                        ->label('Cancelled By')
                        ->placeholder('—'),

                    TextEntry::make('cancellation_reason')
                        ->label('Cancellation Reason')
                        ->placeholder('—')
                        ->columnSpanFull(),
                ]),

            Section::make('Reserved Items')
                ->schema([
                    RepeatableEntry::make('items')
                        ->label('')
                        ->columns(4)
                        ->schema([
                            TextEntry::make('product.product_name')
                                ->label('Product'),

                            TextEntry::make('quantity')
                                ->label('Quantity'),

                            TextEntry::make('unit_price')
                                ->label('Unit Price')
                                ->money('LSL'),

                            TextEntry::make('line_total')
                                ->label('Line Total')
                                ->money('LSL'),
                        ]),
                ]),

            Section::make('Payment History')
                ->schema([
                    RepeatableEntry::make('payments')
                        ->label('')
                        ->columns(3)
                        ->schema([
                            TextEntry::make('payment_date')
                                ->label('Payment Date')
                                ->dateTime('d M Y H:i'),

                            TextEntry::make('paymentMethod.name')
                                ->label('Payment Method'),

                            TextEntry::make('amount_paid')
                                ->label('Amount Paid')
                                ->money('LSL')
                                ->color('success'),

                            TextEntry::make('reference_number')
                                ->label('Reference')
                                ->default('—'),

                            TextEntry::make('cashier.name')
                                ->label('Received By'),

                            TextEntry::make('status')
                                ->label('Payment Status')
                                ->badge(),
                        ]),
                ]),
            Section::make('Refund History')
                ->schema([
                    RepeatableEntry::make('refunds')
                        ->label('')
                        ->columns(3)
                        ->schema([
                            TextEntry::make('refund_number')
                                ->label('Refund Reference')
                                ->weight('bold'),

                            TextEntry::make('refunded_at')
                                ->label('Refund Date')
                                ->dateTime('d M Y H:i'),

                            TextEntry::make('total_amount')
                                ->label('Refund Amount')
                                ->money('LSL')
                                ->color('danger'),

                            TextEntry::make('refund_method')
                                ->label('Refund Method'),

                            TextEntry::make('reference_number')
                                ->label('Transaction Reference')
                                ->placeholder('—'),

                            TextEntry::make('cashier.name')
                                ->label('Processed By'),

                            TextEntry::make('reason')
                                ->label('Reason')
                                ->columnSpanFull(),

                            TextEntry::make('status')
                                ->label('Status')
                                ->badge(),
                        ]),

                    ]),

        ]);
    }

    protected function getRecordQuery(): Builder
    {
        return parent::getRecordQuery()
            ->where('sale_type', 'layby')
            ->where('company_id', auth()->user()->company_id)
            ->where('branch_id', auth()->user()->branch_id)
            ->with([
                'customer',
                'cashier',
                'items.product',
                'payments.paymentMethod',
                'payments.cashier',
            ]);
    }

    protected function getRemainingRefundableAmount(): float
    {
        $received = (float) $this->record->payments()
            ->whereRaw('LOWER(status) = ?', ['completed'])
            ->sum('amount_paid');

        $refunded = (float) $this->record->refunds()
            ->whereRaw('LOWER(status) = ?', ['completed'])
            ->sum('total_amount');

        return max(0, round($received - $refunded, 2));
    }
}