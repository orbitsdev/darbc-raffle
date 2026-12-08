<?php

namespace App\Filament\Resources;

use Filament\Forms;
use Filament\Tables;
use App\Models\Member;
use Filament\Forms\Form;
use Filament\Tables\Table;
use App\Imports\MembersImport;
use Filament\Resources\Resource;
use Filament\Actions\StaticAction;
use Illuminate\Support\Facades\DB;
use Filament\Tables\Actions\Action;
use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Facades\Excel;
use App\Http\Controllers\FilamentForm;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Filament\Tables\Actions\ActionGroup;
use Filament\Tables\Actions\BulkAction;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Collection;
use App\Filament\Pages\Dashboard;
use App\Models\DrawExclusion;

use Filament\Forms\Components\FileUpload;
use Illuminate\Database\Eloquent\Builder;

use App\Filament\Resources\MemberResource\Pages;
use App\Http\Controllers\GlobalActionController;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Filament\Resources\MemberResource\RelationManagers;


class MemberResource extends Resource
{
    protected static ?string $model = Member::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    public static function form(Form $form): Form
    {
        return $form
            ->schema(FilamentForm::memberForm());
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('fullname'),
                Tables\Columns\TextColumn::make('darbc_id')
                ->searchable(isIndividual: true)->label('DARBC ID'),
                Tables\Columns\TextColumn::make('last_name')
                ->searchable(isIndividual: true),
                Tables\Columns\TextColumn::make('first_name')
                    ->searchable(),
                Tables\Columns\TextColumn::make('middle_name')
                    ->searchable(),
                Tables\Columns\TextColumn::make('draw_state')->label(fn () => 'Draw: ' . (Dashboard::activeEvent()?->name ?? 'no active event'))
                    ->state(fn (Member $record) => static::exclusionFor($record) ? 'Excluded' : 'In draw')
                    ->badge()
                    ->color(fn ($state) => $state === 'In draw' ? 'success' : 'danger')
                    ->description(fn (Member $record) => static::exclusionFor($record)?->reason),

                // Tables\Columns\TextColumn::make('id_number')
                //     ->searchable(),
                // Tables\Columns\TextColumn::make('created_at')
                //     ->dateTime()
                //     ->sortable()
                //     ->toggleable(isToggledHiddenByDefault: true),
                // Tables\Columns\TextColumn::make('updated_at')
                //     ->dateTime()
                //     ->sortable()
                //     ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('excluded')->label('Draw (active event)')
                    ->trueLabel('Excluded only')
                    ->falseLabel('In draw only')
                    ->queries(
                        true: fn (Builder $q) => $q->whereHas('drawExclusions', fn ($x) => $x->where('event_id', Dashboard::activeEvent()?->id ?? 0)),
                        false: fn (Builder $q) => $q->whereDoesntHave('drawExclusions', fn ($x) => $x->where('event_id', Dashboard::activeEvent()?->id ?? 0)),
                        blank: fn (Builder $q) => $q,
                    ),
            ])

            ->headerActions([
                Action::make('Clear Table')
                ->label('Clear All Members')

                ->icon('heroicon-o-trash')
                ->button()
                ->hidden(function () {
                    // Never allowed once the raffle has winners: it would erase results.
                    return Member::count() === 0 || \App\Models\Winner::exists();
                })
                ->outlined()
                ->requiresConfirmation() // Ask for confirmation before clearing
                ->modalHeading('Confirm Table Clear')
                ->modalSubheading('Are you sure you want to delete all members? This action cannot be undone.')
                ->action(function (): void {

                   DB::statement('SET FOREIGN_KEY_CHECKS=0;');
Member::truncate();
DB::statement('SET FOREIGN_KEY_CHECKS=1;');



                })
                ->closeModalByClickingAway(false) // Disable closing by clicking outside
                ->modalWidth('md'),
                Action::make('total mebers')
                ->label('Total Members')
                ->modalSubmitAction(false)
                ->icon('heroicon-o-users')
                ->button()
                ->outlined()
                ->modalContent(function (): View {

                    $totalMembers = Member::count();
                    return view(
                        'total-members',
                        ['totalMembers' => $totalMembers,],
                    );
                })
                ->modalCancelAction(fn (StaticAction $action) => $action->label('Close'))
                ->closeModalByClickingAway(false)->modalWidth('2xl'),
                Action::make('Import')
                ->button()
                ->action(function (array $data): void {


                    $file  = Storage::disk('public')->path($data['file']);

                    Excel::import(new MembersImport, $file);

                    if (Storage::disk('public')->exists($data['file'])) {

                        Storage::disk('public')->delete($data['file']);
                    }


                })
                ->icon('heroicon-o-arrow-up-tray')
                ->form([
                    FileUpload::make('file')
                        ->acceptedFileTypes([
                            'application/vnd.ms-excel',
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                            'application/csv',
                            'text/csv',
                            'text/plain',
                        ])
                        ->disk('public')
                        ->directory('imports')
                        ->label('Excel File'),
                ])
                ->outlined()
                ->button()
                ->label('Import Members')
                ->modalHeading('Upload Member File')
                ->modalDescription('Follow these instructions to import members into the system:

            1. Ensure your file is in the correct format (`.xlsx`, `.xls`, or `.csv`).
            2. The file must include these columns:
               - **First Name**: The member\'s first name.
               - **Middle Name**: The member\'s middle name (optional).
               - **Last Name**: The member\'s last name.
               - **DARBC ID**: This must be unique for each member.

            3. If updating existing members, ensure the "DARBC ID" matches records in the system. Otherwise, new members will be created.
            4. Verify your data before uploading to prevent errors.

            Thank you for your cooperation!')

            ])
            ->actions([
                Action::make('exclude')
                    ->label('Exclude from draw')
                    ->icon('heroicon-o-no-symbol')
                    ->color('danger')
                    ->visible(fn (Member $record) => Dashboard::activeEvent() && ! static::exclusionFor($record))
                    ->modalHeading(fn (Member $record) => 'Exclude ' . $record->full_name . ' from this event?')
                    ->modalDescription(fn () => 'Only for "' . Dashboard::activeEvent()?->name . '". They can still join other events. A prize they already won is not affected.')
                    ->form([
                        TextInput::make('reason')->label('Reason (optional)')->placeholder('e.g. Board member, staff, requested')->maxLength(150),
                    ])
                    ->modalSubmitActionLabel('Exclude')
                    ->action(function (Member $record, array $data) {
                        DrawExclusion::updateOrCreate(
                            ['event_id' => Dashboard::activeEvent()->id, 'member_id' => $record->id],
                            ['reason' => $data['reason'] ?: null]
                        );
                        Notification::make()->title($record->full_name . ' excluded from this event')->success()->send();
                    }),
                Action::make('include')
                    ->label('Include again')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (Member $record) => (bool) static::exclusionFor($record))
                    ->requiresConfirmation()
                    ->modalHeading(fn (Member $record) => 'Include ' . $record->full_name . ' in this event again?')
                    ->action(function (Member $record) {
                        DrawExclusion::where('event_id', Dashboard::activeEvent()?->id)->where('member_id', $record->id)->delete();
                        Notification::make()->title($record->full_name . ' is back in the draw')->success()->send();
                    }),
                ActionGroup::make([
                    Tables\Actions\EditAction::make(),
                    Tables\Actions\DeleteAction::make()
                        ->hidden(fn (Member $record) => $record->winners()->exists()),
                ]),
            ])
            ->bulkActions([
                BulkAction::make('excludeMany')
                    ->label('Exclude from draw (this event)')
                    ->icon('heroicon-o-no-symbol')
                    ->color('danger')
                    ->visible(fn () => (bool) Dashboard::activeEvent())
                    ->form([
                        TextInput::make('reason')->label('Reason (optional)')->maxLength(150),
                    ])
                    ->modalDescription(fn () => 'Only for "' . Dashboard::activeEvent()?->name . '". They can still join other events.')
                    ->deselectRecordsAfterCompletion()
                    ->action(function (Collection $records, array $data) {
                        $eventId = Dashboard::activeEvent()->id;
                        foreach ($records as $member) {
                            DrawExclusion::updateOrCreate(['event_id' => $eventId, 'member_id' => $member->id], ['reason' => $data['reason'] ?: null]);
                        }
                        Notification::make()->title($records->count() . ' members excluded from this event')->success()->send();
                    }),
                BulkAction::make('includeMany')
                    ->label('Include in draw (this event)')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn () => (bool) Dashboard::activeEvent())
                    ->requiresConfirmation()
                    ->deselectRecordsAfterCompletion()
                    ->action(function (Collection $records) {
                        DrawExclusion::where('event_id', Dashboard::activeEvent()->id)->whereIn('member_id', $records->modelKeys())->delete();
                        Notification::make()->title($records->count() . ' members back in the draw')->success()->send();
                    }),
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ])->hidden(fn () => \App\Models\Winner::exists()),
            ]);
    }

    /** This member's exclusion for the active event, if any. */
    public static function exclusionFor(Member $record): ?DrawExclusion
    {
        $eventId = Dashboard::activeEvent()?->id;
        if (! $eventId) {
            return null;
        }

        return $record->relationLoaded('drawExclusions')
            ? $record->drawExclusions->firstWhere('event_id', $eventId)
            : $record->drawExclusions()->where('event_id', $eventId)->first();
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('drawExclusions');
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMembers::route('/'),
            'create' => Pages\CreateMember::route('/create'),
            'edit' => Pages\EditMember::route('/{record}/edit'),
        ];
    }
}
