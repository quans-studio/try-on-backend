<?php

namespace App\Enums\System;

enum QueueType: string
{
    case Default = 'default';
    case OrderResultImagesGeneration = 'order-result-images-generation';
}
