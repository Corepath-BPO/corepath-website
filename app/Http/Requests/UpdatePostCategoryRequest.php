<?php

namespace App\Http\Requests;

/**
 * A category is renamed with the same rules it was created with; the slug is
 * re-derived by the controller.
 */
class UpdatePostCategoryRequest extends StorePostCategoryRequest {}
