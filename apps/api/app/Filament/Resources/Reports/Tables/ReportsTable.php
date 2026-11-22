<?php

namespace App\Filament\Resources\Reports\Tables;

use App\Domains\Safety\Actions\ResolveReport;
use App\Domains\Safety\Enums\ReportReason;
use App\Domains\Safety\Enums\ReportStatus;
use App\Domains\Safety\Models\Report;
use App\Domains\Social\Models\Comment;
use App\Domains\Social\Models\Post;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class ReportsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['reporter', 'subject']))
            ->columns([
                TextColumn::make('created_at')->label('Reported')->since()->sortable(),
                TextColumn::make('reason')->badge()->formatStateUsing(fn (ReportReason $state) => Str::headline($state->value)),
                TextColumn::make('subject_type')->label('Type')->badge()->color('gray'),
                TextColumn::make('excerpt')->label('Content')->state(fn (Report $r) => self::excerpt($r->subject))->wrap()->limit(140),
                TextColumn::make('details')->toggleable()->wrap()->limit(80),
                TextColumn::make('reporter.username')->label('Reporter')->prefix('@'),
                TextColumn::make('status')->badge()->color(fn (ReportStatus $state) => match ($state) {
                    ReportStatus::Open => 'danger',
                    ReportStatus::Actioned => 'success',
                    ReportStatus::Dismissed => 'gray',
                }),
            ])
            ->filters([
                SelectFilter::make('status')->options(collect(ReportStatus::cases())->mapWithKeys(fn ($c) => [$c->value => Str::headline($c->value)]))->default(ReportStatus::Open->value),
                SelectFilter::make('subject_type')->label('Type')->options(['post' => 'Post', 'comment' => 'Comment', 'user' => 'User']),
            ])
            ->defaultSort('created_at')
            ->recordActions([
                Action::make('takeDown')
                    ->label(fn (Report $r) => $r->subject_type === 'user' ? 'Suspend account' : 'Remove content')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (Report $r) => $r->status === ReportStatus::Open)
                    ->action(fn (Report $r) => app(ResolveReport::class)($r, auth()->user(), ReportStatus::Actioned)),
                Action::make('dismiss')
                    ->color('gray')
                    ->visible(fn (Report $r) => $r->status === ReportStatus::Open)
                    ->action(fn (Report $r) => app(ResolveReport::class)($r, auth()->user(), ReportStatus::Dismissed)),
            ]);
    }

    private static function excerpt(mixed $subject): string
    {
        return match (true) {
            $subject instanceof Post => $subject->body ?? '(photo post)',
            $subject instanceof Comment => $subject->body,
            $subject instanceof User => '@'.$subject->username.' · '.$subject->display_name,
            default => '(deleted)',
        };
    }
}
