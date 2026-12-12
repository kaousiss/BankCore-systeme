<?php
    class DateExpiration{
        private DateTime $date;

        public function __construct(DateTime $date)
        {
            $this->date = $date;
        }
        public function estValide():bool {
            if($this->date->diff(new DateTime())->y <= 2) return true;
            return false;
        }
        public function getDate() : DateTime
        {
            return $this->date;
        }
        public function setDate(DateTime $date){
            $this->date = $date;
        }
    }