<?php
    interface TransactionRepository{
        public function transaction(int $idTransaction) : Transaction;
        public function enreigistrerTransaction(Transaction $transaction);
    }