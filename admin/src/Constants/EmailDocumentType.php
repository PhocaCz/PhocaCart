<?php
namespace Phoca\Component\Phocacart\Administrator\Constants;

enum EmailDocumentType: int
{
    case Order = 1;
    case Invoice = 2;
    case DeliveryNote = 3;
    case POSReceipt = 4;
}
