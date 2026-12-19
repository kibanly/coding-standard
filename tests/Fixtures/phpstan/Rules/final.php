<?php

declare(strict_types=1);

namespace App\Final;

class Handler
{
}

class SpecialHandler extends Handler
{
}

final class Command
{
}

abstract class Event
{
}

class Listener
{
}

/**
 * @api
 */
class Client
{
}

/**
 * @final
 */
class Mailer
{
}

/**
 * @apiVersion 2
 */
class Webhook
{
}

interface Port
{
}

trait Clock
{
}

enum Status
{
    case Open;
}

function listener(): object
{
    return new class extends Listener {};
}
