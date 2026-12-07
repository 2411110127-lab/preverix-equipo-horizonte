<?php
declare(strict_types=1);
final class MotorEnv
{
    public static function load(): array
    {
        $values=[];$path=dirname(__DIR__,3).'/.env';
        if (is_file($path)) foreach (file($path,FILE_IGNORE_NEW_LINES) as $line) {
            $line=trim($line);if ($line==='' || $line[0]==='#' || strpos($line,'=')===false) continue;
            [$k,$v]=explode('=',$line,2);if (preg_match('/^[A-Z0-9_]+$/D',$k)) $values[$k]=trim($v," \t\"'");
        }
        foreach (['AI_PROVIDER','GEMINI_API_KEY','GEMINI_MODEL','GROQ_API_KEY','GROQ_MODEL'] as $k) { $v=getenv($k);if ($v!==false&&$v!=='')$values[$k]=$v; }
        return $values;
    }
}
