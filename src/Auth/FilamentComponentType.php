<?php

declare(strict_types=1);

namespace Webkernel\Component\AccessControl\Auth;

enum FilamentComponentType: string
{
    case Page = 'page';
    case Widget = 'widget';
    case Resource = 'resource';
    case Cluster = 'cluster';
}
