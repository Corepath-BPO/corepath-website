<?php

namespace App\Http\Controllers;

use App\Enums\GalleryCategory;

/**
 * The public "Community Services" pages -- the company's CSR work.
 */
class CommunityController extends AlbumPageController
{
    protected function category(): GalleryCategory
    {
        return GalleryCategory::Csr;
    }

    protected function componentPrefix(): string
    {
        return 'public/Community';
    }
}
