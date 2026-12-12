<?php
    class DateExpiration{
        private DateTime $date;

        public function __construct(DateTime $date)
        {
            $this->date = $date;
        }
        public function estValide():bool {
            $dateAujourdhui = new DateTime();
            $dateMax = (clone $dateAujourdhui->modify('+2 years'));
            if($this->date > $dateMax) return true;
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