<?php
    class DateExpiration{
        private DateTime $date;

        public function __construct(DateTime $date)
        {
            $this->date = $date;
        }
        public function estValide():bool {
            $dateAujourdhui = new DateTime();
            return $this->date > $dateAujourdhui;
        }
        public function getDate() : DateTime
        {
            return $this->date;
        }
        public function setDate(DateTime $date){
            $this->date = $date;
        }
    }