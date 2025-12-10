<?php

namespace App\Http\Controllers;

use OpenApi\Attributes\Info;
use OpenApi\Attributes\Server;
use OpenApi\Attributes\Tag;

#[Info(
    version: '1.0.0',
    title: 'Translation Management API',
    description: 'API for managing translations with multi-locale support and tagging'
)]
#[Server(url: 'http://localhost:8000/api', description: 'Local development server')]
#[Tag(name: 'Authentication', description: 'Authentication endpoints')]
#[Tag(name: 'Translations', description: 'Translation management endpoints')]
abstract class Controller
{
    //
}
