<?php

namespace Wsmallnews\Comment\Models\Concerns;

use Illuminate\Database\Eloquent\Relations\MorphMany;
use Wsmallnews\Comment\Support\Utils;

/** Makes an identity the addressee of replies. */
trait BeReplyer
{
    public function beReplyerComments(): MorphMany
    {
        // An identity has no data space of its own: its reads keep the tenant rule only.
        return $this->morphMany(Utils::getCommentModel(), 'be_replyer')->tenant();
    }
}
