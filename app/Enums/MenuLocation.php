<?php

namespace App\Enums;

enum MenuLocation: string
{
    case PrimaryHeader = 'primary_header';
    case FooterServices = 'footer_services';
    case FooterCompany = 'footer_company';
    case FooterLegal = 'footer_legal';
}
