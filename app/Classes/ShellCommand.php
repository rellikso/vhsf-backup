<?php

namespace App\Classes;

use Symfony\Component\Process\Process;
use App\Exceptions\ShellCommandFailedException;

class ShellCommand
{
    public static function execute($cmd, $returnOutput = FALSE, $ignoreErrors = FALSE): string
    {
        $process = Process::fromShellCommandline($cmd);

        $processOutput = '';

        $captureOutput = function ($type, $line) use (&$processOutput) {
            $processOutput .= $line;
        };

        try {
            $process->setTimeout(null)
                ->run($captureOutput);

            if ($returnOutput === TRUE) {
                return ((int)$process->getExitCode() == 0 || $ignoreErrors === TRUE) ? $processOutput : (int)$process->getExitCode();
            } else {
                return (int)$process->getExitCode();
            }
        } catch (ProcessFailedException $exception) {
            return $exception->getMessage();
        }
    }
}
