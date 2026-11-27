<?php

namespace Jsvrcek\ICS\Model\Recurrence\DataType;

use Jsvrcek\ICS\Exception\CalendarRecurrenceException;

/**
 * @author justinsvrcek
 * http://tools.ietf.org/html/rfc5545#page-38
 */
class WeekdayNum extends Weekday
{
    const COUNT_FROM_START = null;
    const COUNT_FROM_END = '-';
    
    /**
     * @var integer|null 1-53, or null when the weekday has no ordinal
     */
    private $weekdaynum;
    
    /**
     * @var mixed
     */
    private $countFromStartOrEnd;
    
    /**
     * WeekdayNum(Weekday::TUESDAY) is "TU" (every Tuesday).
     * WeekdayNum(Weekday::TUESDAY, 1) is "1TU" (the first Tuesday).
     * WeekdayNum(Weekday::FRIDAY, 3) is "3FR" (the third Friday).
     * WeekdayNum(Weekday::MONDAY, 2, WeekdayNum::COUNT_FROM_END) is "-2MO"
     * (the second Monday from the end of the period).
     *
     * @param integer $weekday
     * @param integer|null $weekdaynum 1-53, or null for every occurrence of $weekday
     * @param string|null $countFromStartOrEnd
     */
    public function __construct($weekday, $weekdaynum = null, $countFromStartOrEnd = null)
    {
        parent::__construct($weekday);
        
        $this->validateWeekdayNum($weekdaynum);
        $this->validateCountFromStartOrEnd($countFromStartOrEnd);

        if ($weekdaynum === null && $countFromStartOrEnd === self::COUNT_FROM_END) {
            throw new CalendarRecurrenceException('A weekday number is required when counting from the end of the period.');
        }
        
        $this->weekdaynum = $weekdaynum;
        $this->countFromStartOrEnd = $countFromStartOrEnd;
    }

    /**
     * @param string $weekdayNum TU, 1TU, +1TU, -1FR, 10MO, -10TU
     * @return WeekdayNum
     * @throws CalendarRecurrenceException
     */
    public static function fromString($weekdayNum)
    {
        $original = trim($weekdayNum);
        $value = strtoupper($original);

        if (!preg_match('/^([+-]?)(\d{0,2})(SU|MO|TU|WE|TH|FR|SA)$/', $value, $matches)) {
            throw new CalendarRecurrenceException('Invalid BYDAY value in Recurrence Rule (RRULE) string: '.$original);
        }

        $sign = $matches[1];
        $ordinal = $matches[2];
        $day = Weekday::fromString($matches[3])->getWeekday();

        if ($ordinal === '') {
            if ($sign !== '') {
                throw new CalendarRecurrenceException('Invalid BYDAY value in Recurrence Rule (RRULE) string: '.$original);
            }

            return new self($day);
        }

        $countFromStartOrEnd = ($sign === '-') ? self::COUNT_FROM_END : self::COUNT_FROM_START;

        return new self($day, (int)$ordinal, $countFromStartOrEnd);
    }

    /**
     * @return integer|null
     */
    public function getWeekdayNum()
    {
        return $this->weekdaynum;
    }

    /**
     * @return string|null WeekdayNum::COUNT_FROM_START or WeekdayNum::COUNT_FROM_END
     */
    public function getCountFromStartOrEnd()
    {
        return $this->countFromStartOrEnd;
    }
    
    /* (non-PHPdoc)
     * @see Jsvrcek\ICS\Model\Recurrence\DataType.Weekday::__toString()
     */
    public function __toString()
    {
        if ($this->weekdaynum === null) {
            return parent::__toString();
        }

        $prefix = ($this->countFromStartOrEnd === self::COUNT_FROM_END) ? self::COUNT_FROM_END : '';

        return $prefix.$this->weekdaynum.parent::__toString();
    }
    
    /**
     * @param mixed $countFromStartOrEnd
     * @throws CalendarRecurrenceException
     */
    private function validateCountFromStartOrEnd($countFromStartOrEnd)
    {
        if ($countFromStartOrEnd !== self::COUNT_FROM_START && $countFromStartOrEnd !== self::COUNT_FROM_END) {
            throw new CalendarRecurrenceException('You must use WeekdayNum::COUNT_FROM_START or WeekdayNum::COUNT_FROM_END');
        }
    }
    
    /**
     * @param integer $weekdaynum
     * @throws CalendarRecurrenceException
     */
    private function validateWeekdayNum($weekdaynum)
    {
        if ($weekdaynum === null) {
            return;
        }

        if (!is_int($weekdaynum) || $weekdaynum < 1 || $weekdaynum > 53) {
            throw new CalendarRecurrenceException('$weekdaynum must be an integer between 1 and 53');
        }
    }
}
