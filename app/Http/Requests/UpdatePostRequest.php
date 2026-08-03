<?php

namespace App\Http\Requests;

/**
 * Editing a post validates exactly like creating one -- the slug stays
 * optional, and uniqueness is resolved by the controller rather than by a
 * rule, so an author who clears the field gets a fresh slug from the title.
 */
class UpdatePostRequest extends StorePostRequest {}
