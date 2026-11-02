<?php

namespace App\Models;

use Database\Factories\PageViewFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PageView extends Model
{
    /** @use HasFactory<PageViewFactory> */
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'path',
        'route_name',
        'referer_host',
        'referer',
        'ip_hash',
        'user_agent',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    /**
     * Views that arrived from another site, leaving out the sites
     * config/analytics.php hides from the referrer lists.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function fromShownReferrers(Builder $query): void
    {
        $query->whereNotNull('referer_host');

        foreach (config('analytics.hidden_referrers', []) as $host) {
            $query->where('referer_host', '!=', $host)
                ->where('referer_host', 'not like', '%.'.$host);
        }
    }
}
