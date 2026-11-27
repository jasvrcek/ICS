<?php

namespace Jsvrcek\ICS\Tests\Model\Recurrence;

use Jsvrcek\ICS\Exception\CalendarRecurrenceException;
use Jsvrcek\ICS\Model\Recurrence\DataType\Weekday;
use Jsvrcek\ICS\Model\Recurrence\DataType\WeekdayNum;
use Jsvrcek\ICS\Model\Recurrence\DataType\Frequency;

use Jsvrcek\ICS\Utility\Formatter;
use Jsvrcek\ICS\Model\Recurrence\RecurrenceRule;
use PHPUnit\Framework\TestCase;

class RecurrenceRuleTest extends TestCase
{
    /**
     * @covers Jsvrcek\ICS\Model\Recurrence\RecurrentRule::__toString()
     */
    public function testToString()
    {
        $object = new RecurrenceRule(new Formatter());

        $object
            ->setFrequency(new Frequency(Frequency::YEARLY))
            ->setInterval(2)
            ->setCount(10)
            ->addByDay(new WeekdayNum(Weekday::MONDAY, 10, WeekdayNum::COUNT_FROM_START))
            ->addByDay(new WeekdayNum(Weekday::TUESDAY, 10, WeekdayNum::COUNT_FROM_END))
            ->setUntil(new \DateTime('2050-01-01 00:00:00', new \DateTimeZone('UTC')))
        ;
        
        $expected = 'RRULE:FREQ=YEARLY;INTERVAL=2;UNTIL=20500101T000000Z;BYDAY=10MO,-10TU';
        
        $this->assertEquals($expected, $object->__toString());

        //get a new object, test byMonth
        $object = new RecurrenceRule(new Formatter());

        $object
            ->setFrequency(new Frequency(Frequency::WEEKLY))
            ->setInterval(1)
            ->addByMonth(2)
            ->addByMonth(3)
            ->addByMonth(4)
        ;

        $expected = 'RRULE:FREQ=WEEKLY;INTERVAL=1;BYMONTH=2,3,4';
        
        $this->assertEquals($expected, $object->__toString());
    }

    /**
     * Patterns Google Calendar offers beyond a single frequency and interval:
     * nth weekday of the month, specific weekdays, and a day of the month.
     *
     * @covers Jsvrcek\ICS\Model\Recurrence\RecurrentRule::__toString()
     */
    public function testAdvancedRecurrencePatterns()
    {
        // First Tuesday of the month
        $object = new RecurrenceRule(new Formatter());
        $object
            ->setFrequency(new Frequency(Frequency::MONTHLY))
            ->addByDay(new WeekdayNum(Weekday::TUESDAY, 1))
        ;
        $this->assertEquals('RRULE:FREQ=MONTHLY;BYDAY=1TU', $object->__toString());

        // Third Friday of the month
        $object = new RecurrenceRule(new Formatter());
        $object
            ->setFrequency(new Frequency(Frequency::MONTHLY))
            ->addByDay(new WeekdayNum(Weekday::FRIDAY, 3))
        ;
        $this->assertEquals('RRULE:FREQ=MONTHLY;BYDAY=3FR', $object->__toString());

        // Last Friday of the month
        $object = new RecurrenceRule(new Formatter());
        $object
            ->setFrequency(new Frequency(Frequency::MONTHLY))
            ->addByDay(new WeekdayNum(Weekday::FRIDAY, 1, WeekdayNum::COUNT_FROM_END))
        ;
        $this->assertEquals('RRULE:FREQ=MONTHLY;BYDAY=-1FR', $object->__toString());

        // Tuesday and Friday
        $object = new RecurrenceRule(new Formatter());
        $object
            ->setFrequency(new Frequency(Frequency::WEEKLY))
            ->addByDay(new WeekdayNum(Weekday::TUESDAY))
            ->addByDay(new WeekdayNum(Weekday::FRIDAY))
        ;
        $this->assertEquals('RRULE:FREQ=WEEKLY;BYDAY=TU,FR', $object->__toString());

        // Monday through Friday
        $object = new RecurrenceRule(new Formatter());
        $object
            ->setFrequency(new Frequency(Frequency::WEEKLY))
            ->addByDay(new WeekdayNum(Weekday::MONDAY))
            ->addByDay(new WeekdayNum(Weekday::TUESDAY))
            ->addByDay(new WeekdayNum(Weekday::WEDNESDAY))
            ->addByDay(new WeekdayNum(Weekday::THURSDAY))
            ->addByDay(new WeekdayNum(Weekday::FRIDAY))
        ;
        $this->assertEquals('RRULE:FREQ=WEEKLY;BYDAY=MO,TU,WE,TH,FR', $object->__toString());

        // Monthly on the 15th, and yearly on November 26
        $object = new RecurrenceRule(new Formatter());
        $object
            ->setFrequency(new Frequency(Frequency::MONTHLY))
            ->addByMonthDay(15)
        ;
        $this->assertEquals('RRULE:FREQ=MONTHLY;BYMONTHDAY=15', $object->__toString());

        $object = new RecurrenceRule(new Formatter());
        $object
            ->setFrequency(new Frequency(Frequency::YEARLY))
            ->addByMonth(11)
            ->addByMonthDay(26)
            ->setWeekStart(new Weekday(Weekday::SUNDAY))
        ;
        $this->assertEquals('RRULE:FREQ=YEARLY;BYMONTH=11;BYMONTHDAY=26;WKST=SU', $object->__toString());
    }
    
    /**
     * @covers Jsvrcek\ICS\Model\Recurrence\RecurrentRule::parse()
     * @depends testToString
     */
    public function testParse()
    {
        $object = new RecurrenceRule(new Formatter());
        $rRuleString = 'RRULE:FREQ=YEARLY;INTERVAL=2';
        $object->parse($rRuleString);
        $this->assertEquals($rRuleString, $object->__toString());

        $object = new RecurrenceRule(new Formatter());
        $rRuleString = 'RRULE:FREQ=WEEKLY;INTERVAL=4';
        $object->parse($rRuleString);
        $this->assertEquals($rRuleString, $object->__toString());
        
        $object = new RecurrenceRule(new Formatter());
        $rRuleString = 'RRULE:FREQ=WEEKLY;INTERVAL=4;UNTIL=20500101T000000Z';
        $object->parse($rRuleString);
        $this->assertEquals($rRuleString, $object->__toString());
        
        $object = new RecurrenceRule(new Formatter());
        $rRuleString = 'RRULE:FREQ=YEARLY;INTERVAL=2;COUNT=10';
        $object->parse($rRuleString);
        $this->assertEquals(10, $object->getCount());
        $this->assertEquals($rRuleString, $object->__toString());

        $rules = array(
            'RRULE:FREQ=DAILY',
            'RRULE:FREQ=YEARLY',
            'RRULE:FREQ=YEARLY;INTERVAL=2;COUNT=10;BYDAY=10MO,-10TU',
            'RRULE:FREQ=MONTHLY;BYDAY=1TU',
            'RRULE:FREQ=MONTHLY;BYDAY=3FR',
            'RRULE:FREQ=MONTHLY;BYDAY=-1FR',
            'RRULE:FREQ=MONTHLY;INTERVAL=2;BYDAY=1TU',
            'RRULE:FREQ=WEEKLY;BYDAY=TU,FR',
            'RRULE:FREQ=WEEKLY;BYDAY=MO,TU,WE,TH,FR',
            'RRULE:FREQ=WEEKLY;INTERVAL=2;BYDAY=TU',
            'RRULE:FREQ=WEEKLY;COUNT=12;BYDAY=TU',
            'RRULE:FREQ=MONTHLY;BYMONTHDAY=15',
            'RRULE:FREQ=MONTHLY;BYMONTHDAY=-1',
            'RRULE:FREQ=YEARLY;BYMONTH=11;BYMONTHDAY=26',
            'RRULE:FREQ=YEARLY;BYDAY=1SU;BYMONTH=11',
            'RRULE:FREQ=YEARLY;BYDAY=2SU;BYMONTH=3',
            'RRULE:FREQ=WEEKLY;BYDAY=TU,FR;WKST=SU',
            'RRULE:FREQ=WEEKLY;INTERVAL=1;BYMONTH=2,3,4',
        );

        foreach ($rules as $rRuleString) {
            $object = new RecurrenceRule(new Formatter());
            $object->parse($rRuleString);
            $this->assertEquals($rRuleString, $object->__toString());
        }
    }

    /**
     * @covers Jsvrcek\ICS\Model\Recurrence\RecurrentRule::parse()
     */
    public function testParseReadsNthAndSpecificWeekdays()
    {
        $object = new RecurrenceRule(new Formatter());
        $object->parse('RRULE:FREQ=MONTHLY;BYDAY=1TU,-1FR');

        $days = $object->getByDayList();
        $this->assertCount(2, $days);
        $this->assertSame(Weekday::TUESDAY, $days[0]->getWeekday());
        $this->assertSame(1, $days[0]->getWeekdayNum());
        $this->assertSame(WeekdayNum::COUNT_FROM_START, $days[0]->getCountFromStartOrEnd());
        $this->assertSame(Weekday::FRIDAY, $days[1]->getWeekday());
        $this->assertSame(1, $days[1]->getWeekdayNum());
        $this->assertSame(WeekdayNum::COUNT_FROM_END, $days[1]->getCountFromStartOrEnd());

        $object = new RecurrenceRule(new Formatter());
        $object->parse('RRULE:FREQ=WEEKLY;BYDAY=TU,FR');
        $days = $object->getByDayList();
        $this->assertCount(2, $days);
        $this->assertNull($days[0]->getWeekdayNum());
        $this->assertSame(Weekday::TUESDAY, $days[0]->getWeekday());
        $this->assertNull($days[1]->getWeekdayNum());
        $this->assertSame(Weekday::FRIDAY, $days[1]->getWeekday());
    }

    /**
     * Google writes the same parts in a different order, and accepts a leading plus on nth weekdays.
     *
     * @covers Jsvrcek\ICS\Model\Recurrence\RecurrentRule::parse()
     */
    public function testParseNormalizesGoogleCalendarOrder()
    {
        $object = new RecurrenceRule(new Formatter());
        $object->parse('RRULE:FREQ=WEEKLY;WKST=SU;UNTIL=20261231T235959Z;BYDAY=TU,FR');
        $this->assertEquals(
            'RRULE:FREQ=WEEKLY;UNTIL=20261231T235959Z;BYDAY=TU,FR;WKST=SU',
            $object->__toString()
        );

        $object = new RecurrenceRule(new Formatter());
        $object->parse('RRULE:FREQ=WEEKLY;BYDAY=TU;COUNT=12');
        $this->assertEquals('RRULE:FREQ=WEEKLY;COUNT=12;BYDAY=TU', $object->__toString());

        $object = new RecurrenceRule(new Formatter());
        $object->parse('RRULE:FREQ=MONTHLY;BYDAY=+1TU');
        $this->assertEquals('RRULE:FREQ=MONTHLY;BYDAY=1TU', $object->__toString());

        $object = new RecurrenceRule(new Formatter());
        $object->parse('RRULE:FREQ=YEARLY;BYMONTH=11;BYDAY=1SU');
        $this->assertEquals('RRULE:FREQ=YEARLY;BYDAY=1SU;BYMONTH=11', $object->__toString());

        $object = new RecurrenceRule(new Formatter());
        $object->parse('RRULE:FREQ=WEEKLY;BYDAY=MO, TU, WE, TH, FR');
        $this->assertEquals('RRULE:FREQ=WEEKLY;BYDAY=MO,TU,WE,TH,FR', $object->__toString());
    }

    /**
     * @covers Jsvrcek\ICS\Model\Recurrence\RecurrentRule::parse()
     */
    public function testParseReplacesPreviousRule()
    {
        $object = new RecurrenceRule(new Formatter());
        $object->parse('RRULE:FREQ=WEEKLY;BYDAY=TU,FR;WKST=SU');
        $object->parse('RRULE:FREQ=MONTHLY;BYDAY=1TU');

        $this->assertEquals('RRULE:FREQ=MONTHLY;BYDAY=1TU', $object->__toString());
        $this->assertNull($object->getWeekStart());
    }

    /**
     * @covers Jsvrcek\ICS\Model\Recurrence\RecurrentRule::parse()
     */
    public function testParseRequiresFrequency()
    {
        $this->expectException(CalendarRecurrenceException::class);

        $object = new RecurrenceRule(new Formatter());
        $object->parse('RRULE:BYDAY=TU');
    }

    /**
     * @covers Jsvrcek\ICS\Model\Recurrence\RecurrentRule::parse()
     */
    public function testParseRejectsUnsupportedAttribute()
    {
        $this->expectException(CalendarRecurrenceException::class);

        $object = new RecurrenceRule(new Formatter());
        $object->parse('RRULE:FREQ=DAILY;BYSECOND=0');
    }

    /**
     * @covers Jsvrcek\ICS\Model\Recurrence\RecurrentRule::parse()
     */
    public function testParseRejectsInvalidByDay()
    {
        $this->expectException(CalendarRecurrenceException::class);

        $object = new RecurrenceRule(new Formatter());
        $object->parse('RRULE:FREQ=WEEKLY;BYDAY=MOO');
    }

    /**
     * @covers Jsvrcek\ICS\Model\Recurrence\RecurrentRule::parse()
     */
    public function testParseRejectsInvalidByMonth()
    {
        $this->expectException(CalendarRecurrenceException::class);

        $object = new RecurrenceRule(new Formatter());
        $object->parse('RRULE:FREQ=YEARLY;BYMONTH=13');
    }

    public function testWeekdayNumRequiresNumberWhenCountingFromEnd()
    {
        $this->expectException(CalendarRecurrenceException::class);

        new WeekdayNum(Weekday::FRIDAY, null, WeekdayNum::COUNT_FROM_END);
    }
}
