<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PesananResource\Pages;
use App\Filament\Resources\PesananResource\RelationManagers\DetailPesananRelationManager;
use App\Filament\Resources\PesananResource\RelationManagers\PengirimanRelationManager;
use App\Models\Pesanan;
use Filament\Forms;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Tables\Actions\Action;
use Filament\Forms\Form;
use pxlrbt\FilamentExcel\Actions\Tables\ExportAction;
use pxlrbt\FilamentExcel\Exports\ExcelExport;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Notifications\Notification;

class PesananResource extends Resource
{
    protected static ?string $model = Pesanan::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-cart';
    protected static ?string $navigationLabel = 'Pesanan';
    protected static ?string $pluralLabel = 'Data Pesanan';
    protected static ?string $modelLabel = 'Pesanan';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Informasi Pembayaran')
                ->schema([
                    Forms\Components\Placeholder::make('payment_status')
                        ->label('Status Pembayaran')
                        ->content(fn($record) => $record ? match ($record->payment_status) {
                            'belum_bayar' => '🟡 Belum Bayar',
                            'dibayar' => '🟢 Sudah Dibayar',
                            default => $record->payment_status
                        } : '-'),
                ])
                ->columnSpan('full'),

            Forms\Components\Section::make('Status Pesanan')
                ->schema([
                    Forms\Components\Select::make('status')
                        ->label('Status Pesanan')
                        ->options(function ($record) {
                            if (!$record) {
                                return [];
                            }

                            if ($record->payment_status !== 'dibayar') {
                                return [
                                    'menunggu_ongkir' => 'Menunggu Ongkir',
                                    'dibatalkan' => 'Dibatalkan',
                                ];
                            }

                            return [
                                'dikemas' => 'Dikemas',
                                'dikirim' => 'Dikirim',
                                'selesai' => 'Selesai',
                                'dibatalkan' => 'Dibatalkan',
                            ];
                        })
                        ->required()
                        ->disabled(fn($record) => $record && $record->payment_status !== 'dibayar')
                        ->helperText(
                            fn($record) => $record && $record->payment_status !== 'dibayar'
                            ? '⚠️ Status hanya bisa diubah setelah pembayaran berhasil'
                            : null
                        ),
                ])
                ->columnSpan('full'),

            Forms\Components\Section::make('Informasi Pelanggan')
                ->schema([
                    Forms\Components\Placeholder::make('user.name')
                        ->label('Pelanggan')
                        ->content(fn($record) => $record?->user?->name ?? '-'),

                    Forms\Components\Textarea::make('alamat_pengiriman')
                        ->label('Alamat Pengiriman')
                        ->disabled()
                        ->rows(3),

                    Forms\Components\Placeholder::make('total_harga_display')
                        ->label('Total Harga Produk')
                        ->content(fn($record) => $record ? 'Rp ' . number_format($record->total_harga, 0, ',', '.') : '-'),
                ])
                ->columns(1),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table

            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('ID')
                    ->sortable()
                    ->searchable(),

                Tables\Columns\TextColumn::make('user.name')
                    ->label('Pelanggan')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Tanggal')
                    ->dateTime('d M Y H:i')
                    ->sortable(),

                Tables\Columns\TextColumn::make('total_harga')
                    ->label('Total Harga')
                    ->money('idr')
                    ->sortable(),

                // ONGKIR - Editable langsung dari tabel
                Tables\Columns\TextColumn::make('pengiriman.ongkir')
                    ->label('Ongkir')
                    ->money('idr')
                    ->placeholder('Belum diset')
                    ->sortable(),

                Tables\Columns\BadgeColumn::make('pengiriman.metode_pengiriman')
                    ->label('Metode Kirim')
                    ->colors([
                        'success' => 'antar_toko',
                        'info' => 'ekspedisi',
                    ])
                    ->icons([
                        'heroicon-o-building-storefront' => 'antar_toko',
                        'heroicon-o-truck' => 'ekspedisi',
                    ])
                    ->formatStateUsing(fn($state) => match ($state) {
                        'antar_toko' => 'Diantar Toko',
                        'ekspedisi' => 'Ekspedisi',
                        default => '-',
                    }),


                Tables\Columns\BadgeColumn::make('payment_status')
                    ->label('Pembayaran')
                    ->colors([
                        'warning' => 'belum_bayar',
                        'success' => 'dibayar',
                    ])
                    ->formatStateUsing(fn($state) => match ($state) {
                        'belum_bayar' => 'Belum Bayar',
                        'dibayar' => 'Sudah Dibayar',
                        default => $state
                    }),

                // STATUS - Editable langsung dari tabel
                Tables\Columns\SelectColumn::make('status')
                    ->label('Status')
                    ->options(
                        fn($record) => $record->payment_status === 'dibayar'
                        ? [
                            'dikemas' => 'Dikemas',
                            'dikirim' => 'Dikirim',
                            'selesai' => 'Selesai',
                            'dibatalkan' => 'Dibatalkan',
                        ]
                        : [
                            'menunggu_ongkir' => 'Menunggu Ongkir',
                            'dibatalkan' => 'Dibatalkan',
                        ]
                    )
                    ->disabled(fn($record) => $record->payment_status !== 'dibayar')
                    ->selectablePlaceholder(false)
                    ->afterStateUpdated(function ($record, $state) {
                        Notification::make()
                            ->success()
                            ->title('Status diperbarui')
                            ->body("Status pesanan #{$record->id} diubah menjadi: {$state}")
                            ->send();
                    }),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('payment_status')
                    ->label('Status Pembayaran')
                    ->options([
                        'belum_bayar' => 'Belum Bayar',
                        'dibayar' => 'Sudah Dibayar',
                    ]),

                Tables\Filters\SelectFilter::make('status')
                    ->label('Status Pesanan')
                    ->options([
                        'menunggu_ongkir' => 'Menunggu Ongkir',
                        'dikemas' => 'Dikemas',
                        'dikirim' => 'Dikirim',
                        'selesai' => 'Selesai',
                        'dibatalkan' => 'Dibatalkan',
                    ]),
            ])
            ->headerActions([
                // ===== EXPORT EXCEL =====
                ExportAction::make('export_excel')
                    ->label('Export Excel')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->exports([
                        ExcelExport::make()
                            ->fromTable()
                            ->withFilename('laporan-pesanan'),
                    ]),

                // ===== EXPORT PDF =====
                Action::make('export_pdf')
                    ->label('Export PDF')
                    ->icon('heroicon-o-document-arrow-down')
                    ->color('danger')
                    ->action(function ($livewire) {

                        // ambil data sesuai filter tabel
                        $records = $livewire->getFilteredTableQuery()->get();

                        // RINGKASAN
                        $totalPesanan = $records->count();
                        $totalOmzet = $records->sum('total_harga');
                        $totalOngkir = $records->sum(fn($r) => $r->pengiriman->ongkir ?? 0);

                        return response()->streamDownload(function () use ($records, $totalPesanan, $totalOmzet, $totalOngkir) {
                            echo Pdf::loadView('exports.pesanan-pdf', [
                                'records' => $records,
                                'totalPesanan' => $totalPesanan,
                                'totalOmzet' => $totalOmzet,
                                'totalOngkir' => $totalOngkir,
                            ])->output();
                        }, 'laporan-pesanan.pdf');
                    }),
            ])



            ->actions([
                // ACTION: Set Ongkir (hanya untuk yang belum ada ongkir)
                Tables\Actions\Action::make('set_ongkir')
                    ->label('Set Ongkir')
                    ->icon('heroicon-o-truck')
                    ->color('warning')
                    ->visible(fn($record) => !$record->pengiriman || $record->pengiriman->ongkir === null)
                    ->form([
                        Forms\Components\TextInput::make('ongkir')
                            ->label('Ongkos Kirim')
                            ->numeric()
                            ->prefix('Rp')
                            ->required()
                            ->helperText('Masukkan biaya ongkos kirim untuk pesanan ini'),
                    ])
                    ->action(function (Pesanan $record, array $data) {
                        if ($record->pengiriman) {
                            $record->pengiriman->update([
                                'ongkir' => $data['ongkir']
                            ]);
                        } else {
                            $record->pengiriman()->create([
                                'ongkir' => $data['ongkir'],
                                'status_pengiriman' => 'waiting',
                            ]);
                        }

                        Notification::make()
                            ->success()
                            ->title('Ongkir berhasil diset')
                            ->body("Ongkir Rp " . number_format($data['ongkir'], 0, ',', '.') . " telah ditambahkan")
                            ->send();
                    }),

                // ACTION: Update Ongkir (untuk yang sudah ada ongkir)
                Tables\Actions\Action::make('update_ongkir')
                    ->label('Edit Ongkir')
                    ->icon('heroicon-o-pencil')
                    ->color('info')
                    ->visible(fn($record) => $record->pengiriman && $record->pengiriman->ongkir !== null && $record->payment_status !== 'dibayar')
                    ->form([
                        Forms\Components\TextInput::make('ongkir')
                            ->label('Ongkos Kirim')
                            ->numeric()
                            ->prefix('Rp')
                            ->required()
                            ->default(fn($record) => $record->pengiriman?->ongkir),
                    ])
                    ->action(function (Pesanan $record, array $data) {
                        $record->pengiriman->update([
                            'ongkir' => $data['ongkir']
                        ]);

                        Notification::make()
                            ->success()
                            ->title('Ongkir berhasil diupdate')
                            ->send();
                    }),

                // ACTION: Input Resi (untuk pesanan yang dikemas)
                Tables\Actions\Action::make('input_resi')
                    ->label('Input Resi')
                    ->icon('heroicon-o-clipboard-document-check')
                    ->color('success')
                    ->visible(
                        fn($record) =>
                        $record->status === 'dikemas'
                        && $record->payment_status === 'dibayar'
                        && $record->pengiriman
                        && $record->pengiriman->metode_pengiriman === 'ekspedisi'
                    )
                    ->form([
                        Forms\Components\TextInput::make('nomor_resi')
                            ->label('Nomor Resi')
                            ->required()
                            ->placeholder('Contoh: JNE123456789'),

                        Forms\Components\TextInput::make('kurir')
                            ->label('Nama Kurir / Ekspedisi')
                            ->required()
                            ->placeholder('Contoh: JNE, J&T, SiCepat'),
                    ])
                    ->action(function (Pesanan $record, array $data) {
                        $record->pengiriman->update([
                            'nomor_resi' => $data['nomor_resi'],
                            'kurir' => $data['kurir'],
                            'status_pengiriman' => 'shipped',
                        ]);

                        $record->update([
                            'status' => 'dikirim'
                        ]);

                        Notification::make()
                            ->success()
                            ->title('Pesanan berhasil dikirim')
                            ->body("Resi: {$data['nomor_resi']}")
                            ->send();
                    }),

                Tables\Actions\ViewAction::make()
                    ->label('Detail'),
            ])
            ->bulkActions([
                Tables\Actions\BulkAction::make('batalkan_massal')
                    ->label('Batalkan Pesanan')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(function ($records) {
                        $count = 0;
                        foreach ($records as $record) {
                            if ($record->payment_status !== 'dibayar') {
                                $record->update(['status' => 'dibatalkan']);
                                $count++;
                            }
                        }

                        Notification::make()
                            ->success()
                            ->title("$count pesanan berhasil dibatalkan")
                            ->send();
                    })
                    ->deselectRecordsAfterCompletion(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            DetailPesananRelationManager::class,
            PengirimanRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPesanans::route('/'),
            'view' => Pages\ViewPesanan::route('/{record}'),
            'edit' => Pages\EditPesanan::route('/{record}/edit'),
        ];
    }
}