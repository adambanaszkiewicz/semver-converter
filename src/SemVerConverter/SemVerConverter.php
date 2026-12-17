<?php
/**
 * This file is part of the Atline templating system package.
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 *
 * Copyright (c) 2015 - 2018 by Adam Banaszkiewicz
 *
 * @license   MIT License
 * @copyright Copyright (c) 2015 - 2018, Adam Banaszkiewicz
 * @link      https://github.com/requtize/atline
 */

namespace Requtize\SemVerConverter;

use RuntimeException;
use Composer\Semver\VersionParser;
use Composer\Semver\Constraint\Constraint;
use Composer\Semver\Constraint\MultiConstraint;

/**
 * Converts SemVer version (like Composer packages) into integer version with operators.
 * Helps managing versions: store, compare, sort and retrive by conditions.
 *
 * @author Adam Banaszkiewicz https://github.com/requtize
 */
class SemVerConverter
{
    /**
     * How many zeros need to pad?
     * @var integer
     */
    protected $zeros = 3;

    /**
     * How many sections want to generate?
     * Composer SemVer generates 4 by default.
     * @var integer
     */
    protected $sections = 3;

    /**
     * Which side to pad numbers from.
     * @var int
     */
    protected $paddingDirection = STR_PAD_LEFT;

    public function __construct($zeros = 3, $sections = 3, $paddingDirection = STR_PAD_LEFT)
    {
        $this->zeros    = $zeros;
        $this->sections = $sections;
        $this->paddingDirection = $paddingDirection;
    }

    public function convert($version)
    {
        $result = [];

        $baseConstraint = (new VersionParser)->parseConstraints($version);

        if($baseConstraint instanceof MultiConstraint)
        {
            $hasOr = strpos($baseConstraint->__toString(), '||') !== false;

            $constraints = $baseConstraint->getConstraints();

            if($hasOr == false && count($constraints) == 2)
            {
                $result[] = $this->convertFromConstraints($constraints[0], $constraints[1]);
            }
            else
            {
                foreach($constraints as $subConstraint)
                {
                    if($subConstraint instanceof MultiConstraint)
                    {
                        $result[] = $this->convertFromConstraints($subConstraint->getConstraints()[0], $subConstraint->getConstraints()[1]);
                    }
                    else
                    {
                        $result[] = $this->convertFromConstraints($subConstraint);
                    }
                }
            }
        }
        else
        {
            $result = [ $this->convertFromConstraints($baseConstraint) ];
        }

        return $result;
    }

    /**
     * Decodes one version from SemVer to Big Integer.
     */
    public function decode($version)
    {
        $constraint = (new VersionParser)->parseConstraints($version);

        if(! $constraint instanceof Constraint)
        {
            throw new RuntimeException('This method decodes only one verb version.');
        }

        $version = $this->convertVersion($constraint);

        return $version[0];
    }

    /**
     * Encodes version from Big integer to SemVer.
     */
    public function encode($version)
    {
        // Leading zeros carry no information; zeros inside sections do.
        $version = ltrim((string) $version, '0');

        if($version === '')
        {
            $version = '0';
        }

        // Pad to a full number of sections, then cut into chunks of $zeros digits.
        $length   = (int) (ceil(strlen($version) / $this->zeros) * $this->zeros);
        $version  = str_pad($version, $length, '0', STR_PAD_LEFT);
        $sections = array_map('intval', str_split($version, $this->zeros));

        // Always return at least as many sections as configured.
        while(count($sections) < $this->sections)
        {
            array_unshift($sections, 0);
        }

        $version = implode('.', $sections);

        return $version;
    }

    public function convertVersion(Constraint $version)
    {
        // Remove operator
        list($operator, $version) = explode(' ', $version);

        // Remove stability
        list($version) = explode('-', $version);

        // Explode every section
        $sections = explode('.', $version);

        // Remove leading zeros if exists.
        $sections = array_map(function ($val) {
            return (int) $val;
        }, $sections);

        // If there is more sections that we need, we remove last ones
        // to shorts array.
        if(count($sections) > $this->sections)
        {
            list($sections) = array_chunk($sections, $this->sections);
        }
        // Otherwise we add as many as we need.
        else
        {
            while(count($sections) < $this->sections)
            {
                $sections[] = 0;
            }
        }

        // Pad every section with zeros
        $sections = array_map(function ($val) {
            // If any section is longer than padding zeros, we remove last numbers.
            $val = strlen($val) > $this->zeros ? substr($val, 0, $this->zeros) : $val;

            return str_pad($val, $this->zeros, 0, $this->paddingDirection);
        }, $sections);

        $result = '';

        foreach($sections as $section)
        {
            $result .= $section;
        }

        return [ (int) $result, $operator ];
    }

    public function convertFromConstraints(Constraint $from, Constraint $to = null)
    {
        $from = $this->convertVersion($from);

        if($to != null)
        {
            $to = $this->convertVersion($to);
        }
        else
        {
            if($from[1] == '=' || $from[1] == '==')
            {
                $to = $from;

                $to[1]   = '=';
                $from[1] = '=';
            }

            if($from[1] == '>' || $from[1] == '>=')
            {
                $to = [ 999999999999, '<' ];
            }

            if($from[1] == '<' || $from[1] == '<=')
            {
                $to = $from;
                $from = [ 0, '>' ];
            }
        }

        return [
            'from' => $from,
            'to'   => $to
        ];
    }
}
