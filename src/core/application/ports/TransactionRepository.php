<?php
    interface TransactionRepository{
        public function transaction(int $idTransaction) : Transaction;
        public function enregistrerTransaction(Transaction $transaction):void;
    }