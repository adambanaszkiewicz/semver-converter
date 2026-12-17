<?php

use Requtize\SemVerConverter\SemVerConverter;

class SemVerConverterTest extends \PHPUnit\Framework\TestCase
{
    public function testConvertSimple()
    {
        $result = (new SemVerConverter)->convert('1.2.3');
        $this->assertEquals('1002003', $result[0]['from'][0]);
    }

    public function testConvertZeros()
    {
        $result = (new SemVerConverter)->convert('0.0.0');
        $this->assertEquals('0', $result[0]['from'][0]);

        $result = (new SemVerConverter)->convert('0.0');
        $this->assertEquals('0', $result[0]['from'][0]);

        $result = (new SemVerConverter)->convert('0');
        $this->assertEquals('0', $result[0]['from'][0]);
    }

    public function testConvertPatch()
    {
        $result = (new SemVerConverter)->convert('0.0.1');
        $this->assertEquals('1', $result[0]['from'][0]);
        $result = (new SemVerConverter)->convert('0.0.01');
        $this->assertEquals('1', $result[0]['from'][0]);
        $result = (new SemVerConverter)->convert('0.0.001');
        $this->assertEquals('1', $result[0]['from'][0]);

        $result = (new SemVerConverter)->convert('0.0.12');
        $this->assertEquals('12', $result[0]['from'][0]);
        $result = (new SemVerConverter)->convert('0.0.012');
        $this->assertEquals('12', $result[0]['from'][0]);

        $result = (new SemVerConverter)->convert('0.0.123');
        $this->assertEquals('123', $result[0]['from'][0]);
    }

    public function testConvertMinor()
    {
        $result = (new SemVerConverter)->convert('0.1.0');
        $this->assertEquals('1000', $result[0]['from'][0]);
        $result = (new SemVerConverter)->convert('0.01.0');
        $this->assertEquals('1000', $result[0]['from'][0]);
        $result = (new SemVerConverter)->convert('0.001.0');
        $this->assertEquals('1000', $result[0]['from'][0]);

        $result = (new SemVerConverter)->convert('0.12.0');
        $this->assertEquals('12000', $result[0]['from'][0]);
        $result = (new SemVerConverter)->convert('0.012.0');
        $this->assertEquals('12000', $result[0]['from'][0]);

        $result = (new SemVerConverter)->convert('0.123.0');
        $this->assertEquals('123000', $result[0]['from'][0]);
    }

    public function testConvertMajor()
    {
        $result = (new SemVerConverter)->convert('1.0.0');
        $this->assertEquals('1000000', $result[0]['from'][0]);
        $result = (new SemVerConverter)->convert('01.0.0');
        $this->assertEquals('1000000', $result[0]['from'][0]);
        $result = (new SemVerConverter)->convert('001.0.0');
        $this->assertEquals('1000000', $result[0]['from'][0]);

        $result = (new SemVerConverter)->convert('12.0.0');
        $this->assertEquals('12000000', $result[0]['from'][0]);
        $result = (new SemVerConverter)->convert('012.0.0');
        $this->assertEquals('12000000', $result[0]['from'][0]);

        $result = (new SemVerConverter)->convert('123.0.0');
        $this->assertEquals('123000000', $result[0]['from'][0]);
    }

    public function testConvertTwoSegments()
    {
        $result = (new SemVerConverter)->convert('1.2');
        $this->assertEquals('1002000', $result[0]['from'][0]);
        $result = (new SemVerConverter)->convert('11.22');
        $this->assertEquals('11022000', $result[0]['from'][0]);
        $result = (new SemVerConverter)->convert('111.222');
        $this->assertEquals('111222000', $result[0]['from'][0]);
    }

    public function testConvertOneSegment()
    {
        $result = (new SemVerConverter)->convert('1');
        $this->assertEquals('1000000', $result[0]['from'][0]);
        $result = (new SemVerConverter)->convert('11');
        $this->assertEquals('11000000', $result[0]['from'][0]);
        $result = (new SemVerConverter)->convert('111');
        $this->assertEquals('111000000', $result[0]['from'][0]);
    }

    public function testEncodeSimple()
    {
        $cases = [
            100200300 => '100.200.300',
            200300    => '0.200.300',
            300       => '0.0.300',
            100000000 => '100.0.0',
            10000000  => '10.0.0',
            1000000   => '1.0.0',
            100000    => '0.100.0',
            10000     => '0.10.0',
            1000      => '0.1.0',
            100       => '0.0.100',
            10        => '0.0.10',
            1         => '0.0.1',
            123456789 => '123.456.789',
            12345678  => '12.345.678',
            1234567   => '1.234.567',
            123456    => '0.123.456',
            12345     => '0.12.345',
            1234      => '0.1.234',
            123       => '0.0.123',
            12        => '0.0.12',
        ];

        foreach($cases as $number => $expected)
        {
            $this->assertSame($expected, (new SemVerConverter)->encode($number));
        }
    }

    public function testEncodeDecodeRoundTrip()
    {
        $converter = new SemVerConverter;

        foreach([ '10.4.37', '1.2.3', '0.0.10', '0.10.0', '100.0.1', '0.0.0', '999.999.999' ] as $version)
        {
            $this->assertSame($version, $converter->encode($converter->decode($version)));
        }
    }

    public function testEncodeZero()
    {
        $result = (new SemVerConverter)->encode(0);
        $this->assertEquals('0.0.0', $result);

        $result = (new SemVerConverter)->encode('00000000');
        $this->assertEquals('0.0.0', $result);
    }

    public function testConvertFiveDigitsPerSection()
    {
        $converter = new SemVerConverter(5);

        $result = $converter->convert('1.2.3');
        $this->assertEquals('10000200003', $result[0]['from'][0]);

        $result = $converter->convert('10.4.37');
        $this->assertEquals('100000400037', $result[0]['from'][0]);

        $result = $converter->convert('12345.67890.12345');
        $this->assertEquals('123456789012345', $result[0]['from'][0]);
    }

    public function testEncodeFiveDigitsPerSection()
    {
        $cases = [
            '0'               => '0.0.0',
            '1'               => '0.0.1',
            '10'              => '0.0.10',
            '100000'          => '0.1.0',
            '100000400037'    => '10.4.37',
            '10000200003'    => '1.2.3',
            '123456789012345' => '12345.67890.12345',
            '99999999999999'  => '9999.99999.99999',
        ];

        foreach($cases as $number => $expected)
        {
            $this->assertSame($expected, (new SemVerConverter(5))->encode($number));
        }
    }

    public function testEncodeDecodeRoundTripFiveDigitsPerSection()
    {
        $converter = new SemVerConverter(5);

        foreach([ '10.4.37', '1.2.3', '0.0.10', '0.10.0', '100.0.1', '0.0.0', '12345.67890.12345' ] as $version)
        {
            $this->assertSame($version, $converter->encode($converter->decode($version)));
        }
    }

    public function testEncodeFiveDigitsPerSectionWithFourSections()
    {
        $converter = new SemVerConverter(5, 4);

        $this->assertSame('0.0.0.1', $converter->encode(1));
        $this->assertSame('1.2.3.4', $converter->encode($converter->decode('1.2.3.4')));
    }
}
