<?php

declare(strict_types=1);

namespace Webkernel\Component\AccessControl\Discovery;

enum FilamentSurfaceType: string
{
    case Panel = 'panel';
    case Page = 'page';
    case Cluster = 'cluster';
    case Widget = 'widget';
    case Resource = 'resource';
    case ResourcePage = 'resource-page';
    case RelationManager = 'relation-manager';
}
