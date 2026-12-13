<?php

namespace App\Filament\Resources\Students;

use App\Enums\StudentStatus;
use App\Filament\Resources\Students\Pages\ManageStudents;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\StudentMovementService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class StudentResource extends Resource
{
    protected static ?string $model = Student::class;

    protected static ?string $navigationLabel = 'Siswa';

    protected static ?string $modelLabel = 'Siswa';

    protected static ?string $pluralModelLabel = 'Semua Siswa';

    protected static string|\UnitEnum|null $navigationGroup = 'Akademik & Siswa';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('foundation_id')
                    ->relationship('foundation', 'name')
                    ->required(),
                Select::make('school_id')
                    ->relationship('school', 'name')
                    ->required(),
                Select::make('class_id')->relationship('schoolClass', 'name'),
                Select::make('academic_year_id')
                    ->relationship('academicYear', 'name'),
                Select::make('student_user_id')
                    ->relationship('studentUser', 'name'),
                TextInput::make('nis'),
                TextInput::make('nisn'),
                TextInput::make('name')
                    ->required(),
                TextInput::make('gender'),
                TextInput::make('birth_place'),
                DatePicker::make('birth_date'),
                Textarea::make('address')
                    ->columnSpanFull(),
                TextInput::make('parent_name'),
                TextInput::make('parent_phone')
                    ->tel(),
                Select::make('status')
                    ->options(StudentStatus::class)
                    ->default('active')
                    ->required(),
                TextInput::make('tuition_discount_percent')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('tuition_discount_amount')
                    ->required()
                    ->numeric()
                    ->default(0),
                Toggle::make('consent_given')
                    ->label('Orang tua/wali menyetujui pemrosesan data anak (UU PDP)')
                    ->helperText('Wajib dicentang saat membuat siswa baru. Dicatat sebagai persetujuan orang tua.'),
                TextInput::make('consent_guardian_name')
                    ->label('Nama wali yang menyetujui')
                    ->helperText('Wajib diisi saat membuat siswa baru.'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('foundation.name')
                    ->searchable(),
                TextColumn::make('school.name')
                    ->searchable(),
                TextColumn::make('class_id')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('academicYear.name')
                    ->searchable(),
                TextColumn::make('studentUser.name')
                    ->searchable(),
                TextColumn::make('nis')
                    ->searchable(),
                TextColumn::make('nisn')
                    ->searchable(),
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('gender')
                    ->searchable(),
                TextColumn::make('birth_place')
                    ->searchable(),
                TextColumn::make('birth_date')
                    ->date()
                    ->sortable(),
                TextColumn::make('parent_name')
                    ->searchable(),
                TextColumn::make('parent_phone')
                    ->searchable(),
                TextColumn::make('status')
                    ->badge()
                    ->searchable(),
                TextColumn::make('tuition_discount_percent')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('tuition_discount_amount')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                Action::make('suratAktif')
                    ->label('Surat Aktif')
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->url(fn (Student $record): string => route('staff.letter.active', $record))
                    ->openUrlInNewTab()
                    ->visible(fn (Student $record): bool => auth()->user()?->can('view', $record) ?? false),
                Action::make('documents')
                    ->label('Dokumen')
                    ->icon(Heroicon::OutlinedFolderOpen)
                    ->url(fn (Student $record): string => route('staff.documents.index', $record))
                    ->visible(fn (Student $record): bool => auth()->user()?->can('view', $record) ?? false),
                Action::make('promote')
                    ->label('Naik Kelas')
                    ->icon(Heroicon::OutlinedArrowUpCircle)
                    ->color('success')
                    ->visible(fn (Student $record): bool => auth()->user()?->can('update', $record) ?? false)
                    ->schema([
                        Select::make('class_id')
                            ->label('Kelas tujuan')
                            ->relationship('schoolClass', 'name')
                            ->required(),
                        Select::make('academic_year_id')
                            ->label('Tahun ajaran tujuan (kosongkan = mengikuti kelas)')
                            ->relationship('academicYear', 'name'),
                    ])
                    ->action(function (Student $record, array $data) {
                        app(StudentMovementService::class)->promote(
                            $record,
                            SchoolClass::findOrFail($data['class_id']),
                            $data['academic_year_id'] ?? null
                        );
                        Notification::make()->title('Siswa berhasil naik kelas.')->success()->send();
                    }),
                Action::make('moveClass')
                    ->label('Pindah Kelas')
                    ->icon(Heroicon::OutlinedArrowsRightLeft)
                    ->visible(fn (Student $record): bool => auth()->user()?->can('update', $record) ?? false)
                    ->schema([
                        Select::make('class_id')
                            ->label('Kelas tujuan')
                            ->relationship('schoolClass', 'name')
                            ->required(),
                    ])
                    ->action(function (Student $record, array $data) {
                        app(StudentMovementService::class)->moveClass(
                            $record,
                            SchoolClass::findOrFail($data['class_id'])
                        );
                        Notification::make()->title('Siswa berhasil pindah kelas.')->success()->send();
                    }),
                Action::make('transferOut')
                    ->label('Mutasi Keluar')
                    ->icon(Heroicon::OutlinedUserMinus)
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading('Mutasi keluar siswa')
                    ->modalDescription('Status siswa akan menjadi Mutasi Keluar. Riwayat tetap tersimpan.')
                    ->visible(fn (Student $record): bool => auth()->user()?->can('update', $record) ?? false)
                    ->action(function (Student $record) {
                        app(StudentMovementService::class)->transferOut($record);
                        Notification::make()->title('Siswa ditandai mutasi keluar.')->success()->send();
                    }),
                Action::make('graduate')
                    ->label('Luluskan (Alumni)')
                    ->icon(Heroicon::OutlinedAcademicCap)
                    ->color('primary')
                    ->requiresConfirmation()
                    ->modalHeading('Luluskan siswa')
                    ->modalDescription('Status siswa akan menjadi Alumni.')
                    ->visible(fn (Student $record): bool => auth()->user()?->can('update', $record) ?? false)
                    ->action(function (Student $record) {
                        app(StudentMovementService::class)->graduate($record);
                        Notification::make()->title('Siswa berhasil diluluskan menjadi alumni.')->success()->send();
                    }),
                EditAction::make()
                    ->mutateFormDataUsing(function (array $data): array {
                        unset($data['consent_given'], $data['consent_guardian_name']);

                        return $data;
                    }),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageStudents::route('/'),
        ];
    }
}
