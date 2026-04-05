<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductResource\Pages;
use App\Models\Category;
use App\Models\Product;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-bag';

    protected static ?string $navigationLabel = 'Sản phẩm';

    protected static ?string $modelLabel = 'Sản phẩm';

    protected static ?string $pluralModelLabel = 'Sản phẩm';

    protected static ?string $slug = '23810310087/products';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Grid::make(2)
                    ->schema([
                        Forms\Components\Select::make('category_id')
                            ->label('Danh mục')
                            ->relationship('category', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),

                        Forms\Components\Select::make('status')
                            ->label('Trạng thái')
                            ->options([
                                'draft' => 'Bản nháp',
                                'published' => 'Đã đăng',
                                'out_of_stock' => 'Hết hàng',
                            ])
                            ->required()
                            ->default('draft'),

                        Forms\Components\TextInput::make('name')
                            ->label('Tên sản phẩm')
                            ->required()
                            ->maxLength(255)
                            ->rule('regex:/^(?!-).+/')
                            ->validationMessages([
                                'regex' => 'Tên sản phẩm không được bắt đầu bằng dấu gạch ngang.',
                            ])
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Set $set, ?string $state) {
                                $set('slug', Str::slug($state));
                            }),

                        Forms\Components\TextInput::make('slug')
                            ->label('Slug')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),

                        Forms\Components\TextInput::make('price')
                            ->label('Giá')
                            ->required()
                            ->numeric()
                            ->minValue(0)
                            ->suffix('VNĐ')
                            ->validationMessages([
                                'required' => 'Giá không được để trống.',
                                'numeric' => 'Giá phải là số.',
                                'min_value' => 'Giá không được âm.',
                            ]),

                        Forms\Components\TextInput::make('stock_quantity')
                            ->label('Số lượng tồn kho')
                            ->required()
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->validationMessages([
                                'required' => 'Số lượng tồn kho không được để trống.',
                                'numeric' => 'Số lượng tồn kho phải là số.',
                                'integer' => 'Số lượng tồn kho phải là số nguyên.',
                                'min_value' => 'Số lượng tồn kho không được âm.',
                            ]),

                        Forms\Components\TextInput::make('discount_percent')
                            ->label('Phần trăm giảm giá')
                            ->required()
                            ->numeric()
                            ->integer()
                            ->default(0)
                            ->minValue(0)
                            ->maxValue(100)
                            ->suffix('%')
                            ->validationMessages([
                                'required' => 'Phần trăm giảm giá không được để trống.',
                                'numeric' => 'Phần trăm giảm giá phải là số.',
                                'integer' => 'Phần trăm giảm giá phải là số nguyên.',
                                'min_value' => 'Phần trăm giảm giá không được nhỏ hơn 0.',
                                'max_value' => 'Phần trăm giảm giá không được lớn hơn 100.',
                            ]),

                        Forms\Components\Placeholder::make('final_price_preview')
                            ->label('Giá sau giảm')
                            ->content(function (Get $get): string {
                                $price = (float) ($get('price') ?? 0);
                                $discount = (int) ($get('discount_percent') ?? 0);
                                $final = $price - ($price * $discount / 100);

                                return number_format(max($final, 0), 0, ',', '.') . ' VNĐ';
                            }),

                        Forms\Components\FileUpload::make('image_path')
                            ->label('Ảnh')
                            ->image()
                            ->disk('public')
                            ->directory('products')
                            ->visibility('public')
                            ->nullable(),

                        Forms\Components\RichEditor::make('description')
                            ->label('Mô tả')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('image_path')
                    ->label('Ảnh')
                    ->disk('public'),

                Tables\Columns\TextColumn::make('name')
                    ->label('Tên sản phẩm')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('category.name')
                    ->label('Danh mục')
                    ->sortable(),

                Tables\Columns\TextColumn::make('price')
                    ->label('Giá gốc')
                    ->sortable()
                    ->formatStateUsing(fn ($state) => number_format((float) $state, 0, ',', '.') . ' VNĐ'),

                Tables\Columns\TextColumn::make('discount_percent')
                    ->label('Giảm giá')
                    ->formatStateUsing(fn ($state) => $state . '%')
                    ->sortable(),

                Tables\Columns\TextColumn::make('final_price')
                    ->label('Giá sau giảm')
                    ->getStateUsing(function (Product $record) {
                        return $record->final_price;
                    })
                    ->formatStateUsing(fn ($state) => number_format((float) $state, 0, ',', '.') . ' VNĐ'),

                Tables\Columns\TextColumn::make('stock_quantity')
                    ->label('Tồn kho')
                    ->sortable(),

                Tables\Columns\BadgeColumn::make('status')
                    ->label('Trạng thái')
                    ->formatStateUsing(function ($state) {
                        return match ($state) {
                            'draft' => 'Bản nháp',
                            'published' => 'Đã đăng',
                            'out_of_stock' => 'Hết hàng',
                            default => $state,
                        };
                    })
                    ->colors([
                        'gray' => fn ($state) => $state === 'draft',
                        'success' => fn ($state) => $state === 'published',
                        'danger' => fn ($state) => $state === 'out_of_stock',
                    ]),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Ngày tạo')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category_id')
                    ->label('Lọc theo danh mục')
                    ->options(Category::pluck('name', 'id')->toArray()),

                Tables\Filters\SelectFilter::make('status')
                    ->label('Lọc theo trạng thái')
                    ->options([
                        'draft' => 'Bản nháp',
                        'published' => 'Đã đăng',
                        'out_of_stock' => 'Hết hàng',
                    ]),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProduct::route('/create'),
            'edit' => Pages\EditProduct::route('/{record}/edit'),
        ];
    }
}