<?php
namespace App\Http\Controllers;
final class PublicAssetController extends Controller
{
    public function __invoke(string $version, string $file)
    {
        return \App\Support\PublicAssets::serve($version,$file);
    }
}
