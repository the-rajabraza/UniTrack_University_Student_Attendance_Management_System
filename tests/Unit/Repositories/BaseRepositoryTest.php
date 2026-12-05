<?php

declare(strict_types=1);

use App\Models\User;
use App\Repositories\Eloquent\BaseRepository;
use Illuminate\Database\Eloquent\Builder;

/**
 * Concrete test double exposing BaseRepository protected sorting safeguards.
 *
 * @extends BaseRepository<User>
 */
function makeTestRepository(): BaseRepository
{
    return new class extends BaseRepository
    {
        protected function query(): Builder
        {
            return User::query();
        }

        /**
         * @param array<int,string> $allowed
         */
        public function checkSortColumn(?string $column, array $allowed, string $default): string
        {
            return $this->resolveSortColumn($column, $allowed, $default);
        }

        public function checkSortDirection(?string $direction, string $default = 'asc'): string
        {
            return $this->resolveSortDirection($direction, $default);
        }
    };
}

it('enforces strict allowlisted sort columns and blocks sql injection attempts', function (): void {
    $repo = makeTestRepository();
    $allowed = ['name', 'created_at', 'roll_number'];

    expect($repo->checkSortColumn('roll_number', $allowed, 'created_at'))->toBe('roll_number')
        ->and($repo->checkSortColumn('name; DROP TABLE users;--', $allowed, 'created_at'))->toBe('created_at')
        ->and($repo->checkSortColumn(null, $allowed, 'name'))->toBe('name');
});

it('normalizes sort directions strictly to asc or desc', function (): void {
    $repo = makeTestRepository();

    expect($repo->checkSortDirection('DESC'))->toBe('desc')
        ->and($repo->checkSortDirection(' asc '))->toBe('asc')
        ->and($repo->checkSortDirection('random_dir', 'desc'))->toBe('desc')
        ->and($repo->checkSortDirection(null))->toBe('asc');
});
