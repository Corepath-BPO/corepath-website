<?php

namespace App\Http\Controllers;

use App\Enums\GalleryCategory;

/**
 * The public "Life at CorePath" pages.
 */
class LifeController extends AlbumPageController
{
    protected function category(): GalleryCategory
    {
        return GalleryCategory::Life;
    }

    protected function componentPrefix(): string
    {
        return 'public/Life';
    }
}
