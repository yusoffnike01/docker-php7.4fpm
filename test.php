<?php

error_reporting(E_ERROR | E_PARSE);

include('../../../../system_prerequisite.php');
require_once('../../../../tools/tcpdf/config/tcpdf_config_alt.php');
require_once('../../../../tools/tcpdf/tcpdf.php');
setlocale(LC_ALL, "ms_MY");

function numberToRoman($number) {
    $map = array('M' => 1000, 'CM' => 900, 'D' => 500, 'CD' => 400, 'C' => 100, 'XC' => 90, 'L' => 50, 'XL' => 40, 'X' => 10, 'IX' => 9, 'V' => 5, 'IV' => 4, 'I' => 1);
    $returnValue = '';
    while ($number > 0) {
        foreach ($map as $roman => $int) {
            if($number >= $int) {
                $number -= $int;
                $returnValue .= $roman;
                break;
            }
        }
    }
    return $returnValue;
}

$brID = $_POST['id'];

// ========================================================================== START SQL FOR ATTACHMENT ========================================================
$sqlAttachment =    "SELECT
	                    bd.bim_bills_id seq,
                        blm.bim_payto_id IDPENERIMA,
                        blm.bim_payto_name NAMAPENERIMA,
                        CONCAT_WS(' - ', bd.bid_payto_id , bd.bid_payto_name) NAMAPENERIMA2,
                        bid_trans_type TRANS,
                        fty_fund_type FUNDTYPE,
                        at_activity_code ACTIVITYKOD,
                        bd.oun_code PTJ,
                        bd.ccr_costcentre COSTCENTER,
                        acm_acct_code KODAKAUN,
                        vsa_bank_accno NOAKAUN,
                        CONCAT_WS(' - ', bd.vsa_vendor_bank , bm.bnm_bank_desc) BANK,
                        bid_amt AMOUNT,
                        blm.bim_payto_type VENDORTYPE,
                        if(bd.bid_reference, bd.bid_reference, blm.bim_cust_invoice_no) INVOICENO,
                        bim_status INVOICESTATUS,
                        bid_factoring_type FACTORINGTYPE,
                        bid_factoring_id FACTORINGPAYTOID,
                        bid_factoring_name FACTORINGNAME ,
                        bid_fact_bank_name BANKID,
                        bm2.bnm_bank_desc BANKNAME,
                        bid_fact_bank_acctno ACCOUNTNO,
                        case 
							when bid_fact_bank_acctno is null then vsa_bank_accno
                            when bid_fact_bank_acctno is not null then bid_fact_bank_acctno
                        end MAKLUMATAKAUN,
                        case 
							when bid_fact_bank_name is null then CONCAT_WS(' - ', bd.vsa_vendor_bank , bm.bnm_bank_desc)
                            when bid_fact_bank_name is not null then CONCAT_WS(' - ', bid_fact_bank_name , bm2.bnm_bank_desc) 
                        end MAKLUMATBANK

                    FROM " . DB2 . ".bills_details bd
                    LEFT JOIN " . DB2 . ".bills_master blm on blm.bim_bills_id = bd.bim_bills_id
                    LEFT JOIN " . DB2 . ".bank_master bm on bm.bnm_bank_code = bd.vsa_vendor_bank
                    LEFT JOIN " . DB2 . ".bank_master bm2 on bm2.bnm_bank_code = bd.bid_fact_bank_name

                    where bd.bim_bills_id = ?
                    AND bid_trans_type = 'DT'
                    ";
$rsAttachment = executeQueryV2($sqlAttachment, [$brID]);

$nkcheckfactoring = $rsAttachment[0]['FACTORINGPAYTOID'];
$nkcheckfactoring2 = $rsAttachment[1]['FACTORINGPAYTOID'];

/*$factoring = executeQueryV2("SELECT DISTINCT
	                
                        bid_factoring_type FACTORINGTYPE,
                        CONCAT_WS(' - ',bid_factoring_id,bid_factoring_name) FACTORINGNAME,
                        bid_fact_bank_name BANKID,
                        bm2.bnm_bank_desc BANKNAME,
                        bid_fact_bank_acctno ACCOUNTNO,
                        case 
							when bid_fact_bank_acctno is null then vsa_bank_accno
                            when bid_fact_bank_acctno is not null then bid_fact_bank_acctno
                        end MAKLUMATAKAUN,
                        case 
							when bid_fact_bank_name is null then CONCAT_WS(' - ', bd.vsa_vendor_bank , bm.bnm_bank_desc)
                            when bid_fact_bank_name is not null then CONCAT_WS(' - ', bid_fact_bank_name , bm2.bnm_bank_desc) 
                        end MAKLUMATBANK

                    FROM " . DB2 . ".bills_details bd
                    LEFT JOIN " . DB2 . ".bills_master blm on blm.bim_bills_id = bd.bim_bills_id
                    LEFT JOIN " . DB2 . ".bank_master bm on bm.bnm_bank_code = bd.vsa_vendor_bank
                    LEFT JOIN " . DB2 . ".bank_master bm2 on bm2.bnm_bank_code = bd.bid_fact_bank_name

                    where bd.bim_bills_id = ?
                    AND bid_trans_type = 'DT'
                    AND bid_factoring_id IS NOT NULL AND bid_factoring_id <> ''",[$brID])[0];*/
					
$factoring = executeQueryV2("SELECT DISTINCT
                        bid_factoring_type FACTORINGTYPE,
                        CONCAT_WS(' - ',bid_factoring_id,bid_factoring_name) FACTORINGNAME,
                        bid_fact_bank_name BANKID,
                        bm2.bnm_bank_desc BANKNAME,
                        bid_fact_bank_acctno ACCOUNTNO,
						bid_fact_bank_acctno MAKLUMATAKAUN,
						CONCAT_WS(' - ', bid_fact_bank_name , bm2.bnm_bank_desc)  MAKLUMATBANK
                    FROM " . DB2 . ".bills_details bd
                    LEFT JOIN " . DB2 . ".bills_master blm on blm.bim_bills_id = bd.bim_bills_id
                    LEFT JOIN " . DB2 . ".bank_master bm on bm.bnm_bank_code = bd.vsa_vendor_bank
                    LEFT JOIN " . DB2 . ".bank_master bm2 on bm2.bnm_bank_code = bd.bid_fact_bank_name

                    where bd.bim_bills_id = ?
                    AND bid_trans_type = 'DT'
                    AND bid_factoring_id IS NOT NULL AND bid_factoring_id <> ''",[$brID])[0];
					
$PTJ = executeQueryV2("SELECT DISTINCT
						bid_line_no, oun_desc
                    FROM " . DB2 . ".bills_details bd
                    LEFT JOIN " . DB2 . ".organization_unit oun 
					on bd.oun_code = oun.oun_code
                    where bd.bim_bills_id = ?
                    AND bid_trans_type = 'DT'
                    AND oun_desc IS NOT NULL
                    ORDER BY bid_line_no ASC
                    LIMIT 1",[$brID])[0];

$sqlHeader =    "SELECT DISTINCT
                    CASE 
                        -- WHEN bim_system_id = 'ACCR_PR' THEN BM.rqm_requisition_no
                        WHEN bim_system_id = 'ACCR_PO' THEN RQM.rqm_requisition_no
                        ELSE BM.rqm_requisition_no
                    END NOPRE,
                    BM.pom_order_no NOPOR,
                    bim_cust_invoice_no NOINVOIS,
                    BM.bim_bills_no NOBILLS,
                    DATE_FORMAT(bim_cust_invoice_date, '%d/%m/%Y') TARIKHINVOIS,
                    DATE_FORMAT(BM.createddate, '%d/%m/%Y') TARIKHVOUCHER,
                    TIME_FORMAT(BM.createddate, '%r') MASAVOUCHER,
                    CONCAT_WS(' - ', bim_payto_id, bim_payto_name) PENERIMA,
                    bid_payto_name BAYARKEPADA,
                    BM.grm_receive_no GRNWPN,
					(SELECT oun.oun_desc FROM " . DB2 . ".organization_unit oun WHERE oun.oun_code = BM.oun_code AND oun_status = 1) PTJ,
                    CASE
						WHEN bim_payto_type = 'A' AND bim_payto_address IS NULL THEN (SELECT CONCAT_WS(' ', sdd_address1, sdd_address2, sdd_address3, sdd_pcode, sdd_city, sdd_state) FROM " . DB2 . ".student_address WHERE std_student_id = bim_payto_id)
						WHEN bim_payto_type = 'B' AND bim_payto_address IS NULL THEN (SELECT CONCAT_WS(' ', sa_address1, sa_address2, sa_address3, sa_pcode, sa_city, sa_state) FROM " . DB2 . ".staff_address WHERE sa_address_type = 1 AND stf_staff_id = bim_payto_id)
						WHEN bim_payto_type = 'C' AND bim_payto_address IS NULL THEN (SELECT CONCAT_WS(' ', vcs_addr1, vcs_addr2, vcs_addr3) FROM " . DB2 . ".vend_customer_supplier WHERE vcs_iscreditor = 'Y' AND vcs_vendor_code = bim_payto_id)
						WHEN bim_payto_type = 'D' AND bim_payto_address IS NULL THEN (SELECT CONCAT_WS(' ', vcs_addr1, vcs_addr2, vcs_addr3) FROM " . DB2 . ".vend_customer_supplier WHERE vcs_isdebtor = 'Y' AND vcs_vendor_code = bim_payto_id)
						WHEN bim_payto_type = 'E' AND bim_payto_address IS NULL THEN (SELECT CONCAT_WS(' ', spn_address1, spn_address2, spn_city, spn_postcode, spn_state) FROM " . DB2 . ".sponsor WHERE spn_sponsor_code = bim_payto_id)
						WHEN bim_payto_type = 'F' AND bim_payto_address IS NULL THEN (SELECT CONCAT_WS(' ', iit_address1, iit_address2, iit_address3, iit_pcode, iit_city, lde_description) FROM " . DB2 . ".investment_institution, " . DB2 . ".lookup_details WHERE iit_inst_code = bim_payto_id AND lma_code_name='state' AND lde_value = iit_state)
						WHEN bim_payto_type = 'G' AND bim_payto_address IS NULL THEN (SELECT CONCAT_WS(' ', vcs_addr1, vcs_addr2, vcs_addr3) FROM " . DB2 . ".vend_customer_supplier WHERE vcs_vendor_bank !='' AND vcs_vendor_bank IS NULL AND vcs_vendor_code = bim_payto_id)
						ELSE bim_payto_address
                    END PAYTOADDRESS,
                    bim_payto_type TYPEPAYTO,
                    UPPER(bim_bills_desc) BUTIRANITEM,
                    CASE
                        WHEN bim_payee_count = 'I' THEN vsa_bank_accno
                        WHEN bim_payee_count = 'K' THEN 'SEPERTI DILAMPIRAN'
                    END NOAKAUNBANK,
                    CASE
                        WHEN bim_payee_count = 'I' THEN CONCAT_WS(' - ', BD.vsa_vendor_bank, BMS.bnm_bank_desc)
                        WHEN bim_payee_count = 'K' THEN 'SEPERTI DILAMPIRAN'
                    END NAMABANK,
                    BD.ccr_costcentre PUSATKOS,
                    BD.fty_fund_type FUNDTYPE,
                    vma_vch_status STATUSVOUCHER,
                    BD.acm_acct_code ACCOUNTCODE,
                    ifnull(RQM1.rqm_agg_no, RQM.rqm_agg_no) NOAGG,
                    bim_conversion_rate,
                    bim_currency_unit,
                    bim_currency_code,
                    bim_ent_amt,
                    bim_system_id
                FROM " . DB2 . ".bills_master BM
                JOIN  " . DB2 . ".bills_details BD ON BM.bim_bills_id = BD.bim_bills_id
                LEFT JOIN  " . DB2 . ".voucher_details VD ON BM.bim_bills_no = VD.bim_bills_no
                LEFT JOIN  " . DB2 . ".voucher_master VM ON VD.vma_voucher_id = VM.vma_voucher_id
                LEFT JOIN  " . DB2 . ".bank_master BMS ON BMS.bnm_bank_code = BD.vsa_vendor_bank
				LEFT JOIN  " . DB2 . ".purchase_order_master POM on BM.pom_order_no=POM.pom_order_no
                LEFT JOIN  " . DB2 . ".purchase_order_details POD on POM.pom_order_id=POD.pom_order_id
                LEFT JOIN  " . DB2 . ".requisition_master RQM ON POD.rqm_requisition_no = RQM.rqm_requisition_no
                LEFT JOIN  " . DB2 . ".requisition_master RQM1 ON BM.rqm_requisition_no = RQM1.rqm_requisition_no
                WHERE BM.bim_bills_id = ?
		        ";
$rsHeader = executeQueryV2($sqlHeader, [$brID]);

// $workflow = executeQueryV2("SELECT was_status, was_notes, was.createdby, DATE_FORMAT(was.createddate, '%d/%m/%Y') createddate, 
//                                 DATE_FORMAT(was.createddate, '%r') createdtime, was_extended_field->>'$.createdby_name' createdby_name,
//                                 was_sequence, ssc_service_desc

//                     FROM ".DB2.".wf_application_status was
//                     LEFT JOIN ".DB2.".staff stf ON stf.stf_ad_username = was.createdby
//                     LEFT JOIN ".DB2.".staff_service ss ON ss.stf_staff_id = stf.stf_ad_username AND ss.stf_staff_id = stf.stf_staff_id
//                     LEFT JOIN ".DB2.".service_scheme sc ON (ss.sts_jobcode=sc.ssc_service_code OR ssc_service_code = was_createdby_position_code)
//                     WHERE was_application_id = ? 
//                     AND was_workflow_code = 'BILLREG_AP'
//                     ORDER BY was_sequence asc", [$rsHeader[0]['NOBILLS']]);

// $workflow = executeQueryV2("SELECT 'aktif' was_status, 'lala' was_notes, 'lili' createdby, '1235' createddate, 
//                                 '1235 6' createdtime, 'smkdas' createdby_name,
//                                 '78' was_sequence, 'sdasd' ssc_service_desc", []);

$_POST['bill_no'] = $rsHeader[0]['NOBILLS'];

$no_siri = executeQueryV2("SELECT row_num FROM (
							SELECT 
							   bim_bills_no, 
							   bim_bills_id,
							  LPAD(ROW_NUMBER() OVER (
								  PARTITION BY substring(bim_bills_no,-4,2)
								  ORDER BY substring(bim_bills_no,-4,4) ASC
							   ) ,4, 0)  row_num
							FROM 
							   " . DB2 . ".bills_master
							WHERE
							bim_bills_no IS NOT NULL AND 
							bim_extended_field->>'$.isMigration' IS NULL
							AND substring(bim_bills_no,-4,2) = substring(?,-4,2)
							ORDER BY substring(bim_bills_no,-4,4) ASC)xx WHERE bim_bills_no = ?",
							[$rsHeader[0]['NOBILLS'],$rsHeader[0]['NOBILLS']])[0]['row_num'];
							
$GLOBALS['no_siri'] = strtoupper($no_siri);

$workflow = $_POST['workflow'] = executeQueryV2("
	SELECT
		stf.stf_staff_id,
		was_status, was_notes, was.createdby, DATE_FORMAT(was.createddate, '%d/%m/%Y') createddate, 
		DATE_FORMAT(was.createddate, '%r') createdtime, was_extended_field->>'$.createdby_name' createdby_name,
		was_sequence, ssc_service_desc
	FROM
		".DB2.".wf_application_status was
		LEFT JOIN ".DB2.".staff stf ON stf.stf_ad_username = was.createdby
		LEFT JOIN ".DB2.".staff_service ss ON ss.stf_staff_id = stf.stf_ad_username AND ss.stf_staff_id = stf.stf_staff_id
		LEFT JOIN ".DB2.".service_scheme sc ON (ss.sts_jobcode=sc.ssc_service_code OR ssc_service_code = was_createdby_position_code)
	WHERE
		was_application_id = ? 
		AND was_workflow_code = 'BILLREG_AP'
	ORDER BY was_sequence asc
", [$_POST['bill_no']]);

class MYPDF extends TCPDF {
	public function Header() {

	}
	public function Footer() {
		$this->SetFont('helvetica', '', 8);
		$tDate = date('d/m/Y');
		$tHour = date("h:i:s A");

		$this->writeHTML('
			<table border="0" cellspacing="0" cellpadding="0">
				<tr>
					<td></td>
					<td align="center">'.($this->getAliasNumPage() . '/' . $this->getAliasNbPages()).'</td>
					<td align="right">'.('Tarikh: '.$tDate.'    Masa: '.$tHour).'</td>
				</tr>
			</table>
		', true, false, true, false, '');
	}
}

$pdf = new MYPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
$convertText = new NumberFormatter("ms_MS", NumberFormatter::SPELLOUT);

$pdf->SetCreator(PDF_CREATOR);
$pdf->SetTitle('DAFTAR AKAUN PEMIUTANG (PDF)');
$pdf->SetMargins(PDF_MARGIN_LEFT-10, PDF_MARGIN_TOP-10, PDF_MARGIN_RIGHT-10);
$pdf->SetFooterMargin(20);
$pdf->SetAutoPageBreak(true, 20);
$pdf->SetFont('helvetica', '', 8);
$pdf->AddPage('P', 'A4');

$sqlDT = executeQueryV2("SELECT 
                    bid_trans_type JENISTRANSAKSI,
                    bid_amt AMAUN,
                    CASE 
                        -- WHEN bim_system_id = 'ACCR_PR' THEN BM.rqm_requisition_no
                        WHEN bim_system_id = 'ACCR_PO' THEN CONCAT_WS(' - ', RD.itm_item_code, (SELECT itm_item_desc FROM " . DB2 . ".item_main IM WHERE IM.itm_item_code = RD.itm_item_code))
                        ELSE CONCAT_WS(' - ', RD2.itm_item_code, (SELECT itm_item_desc FROM " . DB2 . ".item_main IM WHERE IM.itm_item_code = RD2.itm_item_code))
                    END KODITEM,
					BD.fty_fund_type FUND,
					BD.ccr_costcentre COSTCENTER,
					CONCAT_WS('-',BD.fty_fund_type,BD.at_activity_code,BD.oun_code,BD.ccr_costcentre) PROJECTCODE,
					BD.acm_acct_code KODAKAUN,
					(SELECT acm.acm_acct_desc FROM " . DB2 . ".account_main acm WHERE acm.acm_acct_code = BD.acm_acct_code) PERIHAL,
                    CONCAT_WS('-', BD.fty_fund_type, BD.at_activity_code, BD.oun_code, BD.ccr_costcentre, BD.cpa_project_no, BD.acm_acct_code) KODDETAIL,
					BD.cpa_project_no PROJEKNO,
					CONCAT_WS(' - ',bid_payto_id,bid_payto_name) PAYTO,
					vsa_bank_accno NOAKAUNBANK,
					-- CONCAT_WS(' - ', BD.vsa_vendor_bank, BMS.bnm_bank_desc) NAMABANK
                    BD.vsa_vendor_bank NAMABANK
                    
                FROM " . DB2 . ".bills_master BM
                JOIN  " . DB2 . ".bills_details BD ON BM.bim_bills_id = BD.bim_bills_id
                -- LEFT JOIN  " . DB2 . ".voucher_details VD ON BM.bim_bills_no = VD.bim_bills_no
                -- LEFT JOIN  " . DB2 . ".voucher_master VM ON VD.vma_voucher_id = VM.vma_voucher_id
                LEFT JOIN  " . DB2 . ".bank_master BMS ON BMS.bnm_bank_code = BD.vsa_vendor_bank
				LEFT JOIN  " . DB2 . ".purchase_order_master POM on BM.pom_order_no=POM.pom_order_no
                LEFT JOIN  " . DB2 . ".purchase_order_details POD on POM.pom_order_id=POD.pom_order_id AND POD.pod_line_no = BD.pom_order_lineno
                LEFT JOIN  " . DB2 . ".requisition_master RQM ON POD.rqm_requisition_no = RQM.rqm_requisition_no
                LEFT JOIN " . DB2 . ".requisition_details RD ON RD.rqm_requisition_id = RQM.rqm_requisition_id AND RD.acm_acct_code = BD.acm_acct_code AND RD.rqd_line_no = BD.pom_order_lineno
                LEFT JOIN  " . DB2 . ".requisition_master RQM1 ON BM.rqm_requisition_no = RQM1.rqm_requisition_no
                LEFT JOIN " . DB2 . ".requisition_details RD2 ON RD2.rqm_requisition_id = RQM1.rqm_requisition_id AND RD2.acm_acct_code = BD.acm_acct_code AND RD2.rqd_line_no = BD.pom_order_lineno
                WHERE BM.bim_bills_id = ?
				AND bid_trans_type = 'DT'
				ORDER BY bid_trans_type DESC"
		        , [$brID]);

$sqlCR=    executeQueryV2("SELECT 
                    bid_trans_type JENISTRANSAKSI,
                    bid_amt AMAUN,
                    CASE 
                        -- WHEN bim_system_id = 'ACCR_PR' THEN BM.rqm_requisition_no
                        WHEN bim_system_id = 'ACCR_PO' THEN CONCAT_WS(' - ', RD.itm_item_code, (SELECT itm_item_desc FROM " . DB2 . ".item_main IM WHERE IM.itm_item_code = RD.itm_item_code))
                        ELSE CONCAT_WS(' - ', RD2.itm_item_code, (SELECT itm_item_desc FROM " . DB2 . ".item_main IM WHERE IM.itm_item_code = RD2.itm_item_code))
                    END KODITEM,
					BD.fty_fund_type FUND,
					BD.ccr_costcentre COSTCENTER,
					CONCAT_WS('-',BD.fty_fund_type,BD.at_activity_code,BD.oun_code,BD.ccr_costcentre) PROJECTCODE,
					BD.acm_acct_code KODAKAUN,
					(SELECT acm.acm_acct_desc FROM " . DB2 . ".account_main acm WHERE acm.acm_acct_code = BD.acm_acct_code) PERIHAL,
                    CONCAT_WS('-', BD.fty_fund_type, BD.at_activity_code, BD.oun_code, BD.ccr_costcentre, BD.cpa_project_no, BD.acm_acct_code) KODDETAIL,
					BD.cpa_project_no PROJEKNO,
					CONCAT_WS(' - ',bid_payto_id,bid_payto_name) PAYTO,
					vsa_bank_accno NOAKAUNBANK,
					-- CONCAT_WS(' - ', BD.vsa_vendor_bank, BMS.bnm_bank_desc) NAMABANK
                    BD.vsa_vendor_bank NAMABANK
                    
                FROM " . DB2 . ".bills_master BM
                JOIN  " . DB2 . ".bills_details BD ON BM.bim_bills_id = BD.bim_bills_id
                -- LEFT JOIN  " . DB2 . ".voucher_details VD ON BM.bim_bills_no = VD.bim_bills_no
                -- LEFT JOIN  " . DB2 . ".voucher_master VM ON VD.vma_voucher_id = VM.vma_voucher_id
                LEFT JOIN  " . DB2 . ".bank_master BMS ON BMS.bnm_bank_code = BD.vsa_vendor_bank
				LEFT JOIN  " . DB2 . ".purchase_order_master POM on BM.pom_order_no=POM.pom_order_no
                LEFT JOIN  " . DB2 . ".purchase_order_details POD on POM.pom_order_id=POD.pom_order_id AND POD.pod_line_no = BD.pom_order_lineno
                LEFT JOIN  " . DB2 . ".requisition_master RQM ON POD.rqm_requisition_no = RQM.rqm_requisition_no
                LEFT JOIN " . DB2 . ".requisition_details RD ON RD.rqm_requisition_id = RQM.rqm_requisition_id AND RD.acm_acct_code = BD.acm_acct_code AND RD.rqd_line_no = BD.pom_order_lineno
                LEFT JOIN  " . DB2 . ".requisition_master RQM1 ON BM.rqm_requisition_no = RQM1.rqm_requisition_no
                LEFT JOIN " . DB2 . ".requisition_details RD2 ON RD2.rqm_requisition_id = RQM1.rqm_requisition_id AND RD2.acm_acct_code = BD.acm_acct_code AND RD2.rqd_line_no = BD.pom_order_lineno
                WHERE BM.bim_bills_id = ?
				AND bid_trans_type = 'CR'
				ORDER BY bid_trans_type DESC"
		        , [$brID]);

//SENARAI SEMAK UNTUK ARAHAN PEMBAYARAN

$senarai_semak=    executeQueryV2("SELECT 
					BM.bim_bills_id,
                    BD.acm_acct_code KODAKAUN,
					(SELECT acm.acm_acct_desc FROM " . DB2 . ".account_main acm WHERE acm.acm_acct_code = BD.acm_acct_code) KETERANGANAKAUN  ,
                    CAM.cam_purpose PERKARA,
                    GROUP_CONCAT(CONCAT_WS('. ',cad_sequence_no,CAD.cad_checklist) SEPARATOR '<br>')  CHECKLIST,
					CAM.cam_checklist_id
                FROM " . DB2 . ".bills_master BM
                JOIN  " . DB2 . ".bills_details BD ON BM.bim_bills_id = BD.bim_bills_id
                JOIN " . DB2 . ".checklist_ap_master CAM ON BD.acm_acct_code = CAM.acm_acct_code 
                JOIN " . DB2 . ".checklist_ap_details CAD ON CAM.cam_checklist_id = CAD.cam_checklist_id
                WHERE BM.bim_bills_id = ?
				AND 
                bid_trans_type = 'DT'
                GROUP BY BD.acm_acct_code
				ORDER BY bid_line_no,cad_sequence_no ASC"
		        , [$brID]);



$check = '"../../../../custom/report/senarai/AccountPayable/uncheckbox.jpg" height="8"';
				
				
$systemid = $rsHeader[0]['bim_system_id'];
if($systemid == 'PETTY_CASH'){
    //nak dptkan nama bank
    $sqlnamabank = "SELECT concat_ws(' - ', bnm_bank_code, bnm_bank_desc) namabank FROM " . DB2 . ".bank_master WHERE bnm_bank_code = '40'";
    $rsnamabank = executeQueryV2($sqlnamabank)[0]['namabank'];

    $namabank =  $rsnamabank;
    $noakaun = '0000';

}
else {
    $namabank = $rsHeader[0]['NAMABANK'];
    $noakaun = $rsHeader[0]['NOAKAUNBANK'];
}

$org = executeQueryV2("SELECT org_desc FROM ".DB2.".organization WHERE org_status= 1")[0]['org_desc'];

$bdr_top    = 'border-top-style:1;';
$bdr_btm    = 'border-bottom-style:1;';
$bdr_lft    = 'border-left-style:1;';
$bdr_rgt    = 'border-right-style:1;';
$txt_cntr    = "text-align:center;";
$txt_right    = "text-align:right;";
$txt_left    = "text-align:left;";

$txt = '

    <table border="0" cellspacing="0" cellpadding="1" >
		<thead>
			<tr id="head1">
                '.(PROJECT_TYPE=='maips'?'
                    <th width="20%" rowspan="3" style="' . $bdr_lft . $bdr_rgt . $bdr_top . $txt_cntr . '"><br><br><img src="../../../../upload/logo/logo_project.jpg" height="60"></th>
                ':'
                    <th width="20%" rowspan="3" style="' . $bdr_lft . $bdr_rgt . $bdr_top . $txt_cntr . '"><br><br><img src="../../../../upload/logo/logo_project.jpg" height="40"></th>
                ').'
                    <th width="80%" style="' . $bdr_rgt . $bdr_top . $txt_cntr . ' font-size:40px"><br><br><b>'.$org.'</b></th>

			</tr>
			<tr id="head3">
				<th width="80%" style="' . $bdr_rgt . $txt_cntr . 'font-size:40px"><b>DAFTAR AKAUN PEMIUTANG</b></th>
			</tr>
			<tr id="head2">
				<th width="80%" style="' . $bdr_rgt . $txt_cntr . ' font-size:20px"></th>
			</tr>
		</thead>
	</table>
';

$pdf->writeHTML($txt, false, false, true, false, '');

if(!!$rsHeader[0]['bim_conversion_rate'] && !!$rsHeader[0]['bim_currency_unit']){
    $dataAppend = $rsHeader[0]['bim_conversion_rate'].' / '.$rsHeader[0]['bim_currency_unit'].' Unit   ';
    $dataAppend2 = number_format($rsHeader[0]['bim_ent_amt'], 2).' ('.$rsHeader[0]['bim_currency_code'].')';
}

if(!!$rsHeader[0]['bim_currency_code']){
    $fieldAppend1 = 'Kadar Pertukaran: ';
    $dataAppend = $rsHeader[0]['bim_conversion_rate'].' / '.$rsHeader[0]['bim_currency_unit'].' Unit   ';
    
    $fieldAppend2 = 'Jumlah($): ';
    $dataAppend2 = number_format($rsHeader[0]['bim_ent_amt'], 2).' ('.$rsHeader[0]['bim_currency_code'].')';
}

$txt ='
<table border="0" cellspacing="0" cellpadding="4" >
    <thead>
        <tr>
            <th width="20%" style="' . $bdr_lft . $txt_left . $bdr_top . '"><b>No APN: </b></th>
            <th width="30%" style="' .  $bdr_rgt . $txt_left . $bdr_top . '">' . $rsHeader[0]['NOBILLS'] . '</th>
            <th width="20%" style="' . $txt_left . $bdr_top . '"><b>No PRE: </b></th>
            <th width="30%" style="' . $bdr_rgt . $txt_left . $bdr_top . '">' . $rsHeader[0]['NOPRE'] . '</th>
        </tr>
		<tr>
            <th width="20%" style="' . $bdr_lft . $txt_left . '"><b>PTJ: </b></th>
            <th width="30%" style="' . $bdr_rgt . $txt_left . '">' . $PTJ['oun_desc'] . '</th>
            <th width="20%" style="' . $txt_left . '"><b>No POR: </b></th>
            <th width="30%" style="' . $bdr_rgt . $txt_left . '">' . $rsHeader[0]['NOPOR'] . '</th>
        </tr>
    </thead>
    <thead>
        <tr>
            <th width="20%" style="' . $bdr_lft . $txt_left . '"><b>No Invois: </b></th>
            <th width="30%" style="' . $bdr_rgt . $txt_left .'">' . $rsHeader[0]['NOINVOIS'] . '</th>
            <th width="20%" style="' . $txt_left . '"><b>No Agreement: </b></th>
            <th width="30%" style="' . $bdr_rgt . $txt_left . '">' . $rsHeader[0]['NOAGG'] . '</th>
        </tr>
        <tr>
            <th width="20%" style="' . $bdr_lft . $txt_left . '"><b>Tarikh Invois: </b></th>
            <th width="30%" style="' . $bdr_rgt . $txt_left .'">' . $rsHeader[0]['TARIKHINVOIS'] . '</th>
            <th width="20%" style="' . $txt_left . '"><b>GRN/WPN: </b></th>
            <th width="30%" style="' . $bdr_rgt . $txt_left . '">' . $rsHeader[0]['GRNWPN'] . '</th>
        </tr>
        <tr>
            <th width="20%" style="' . $bdr_lft . $bdr_top . $txt_left . '"><b>Maklumat Faktoring:</b></th>
            <th width="30%" style="' . $bdr_top . $bdr_rgt . $txt_cntr .'"></th>
            <th width="20%" style="' . $txt_left . '"><b>'.$fieldAppend1.'</b></th>
            <th width="30%" style="' . $bdr_rgt . $txt_left . '">'.$dataAppend.'</th>
        </tr>
        <tr>
            <th width="20%" style="' . $bdr_lft . $txt_left . '">Nama: </th>
            <th width="30%" style="' . $bdr_rgt . $txt_left .'">' . $factoring['FACTORINGNAME'] . '</th>
            <th width="20%" style="' . $txt_left . '"><b>'.$fieldAppend2.'</b></th>
            <th width="30%" style="' . $bdr_rgt . $txt_left . '">'.$dataAppend2.'</th>
        </tr>
		<tr>
            <th width="20%" style="' . $bdr_lft . $txt_left . '">Bank: </th>
            <th width="30%" style="' . $bdr_rgt . $txt_left .'">' . $factoring['MAKLUMATBANK'] . '</th>
            <th width="20%" style="' . $txt_left . '"><b></b></th>
            <th width="30%" style="' . $bdr_rgt . $txt_cntr . '"></th>
        </tr>
		<tr>
            <th width="20%" style="' . $bdr_lft . $txt_left . $bdr_btm . '">Akaun Bank: </th>
            <th width="30%" style="' . $bdr_rgt . $txt_left . $bdr_btm .'">' . $factoring['MAKLUMATAKAUN'] . '</th>
            <th width="20%" style="' . $txt_left . $bdr_btm . '"><b></b></th>
            <th width="30%" style="' . $bdr_rgt . $txt_cntr . $bdr_btm . '"></th>
        </tr>
        <!-- <tr>
            <th width="20%" style="' . $bdr_lft . $txt_left . $bdr_btm .'"><b></b></th>
            <th width="30%" style="' . $bdr_rgt . $txt_cntr . $bdr_btm .'"></th>
            <th width="20%" style="' . $txt_left . $bdr_btm .'"><b></b></th>
            <th width="30%" style="' . $bdr_rgt . $txt_cntr . $bdr_btm .'"> </th>
        </tr>-->
    </thead>
    <thead>
        <tr>
            <th width="100%" style="' . $bdr_lft . $txt_left . $bdr_rgt . $bdr_btm . '"><b>Perihal Bayaran : </b><br>' . $rsHeader[0]['BUTIRANITEM'] . '</th>
           <!-- <th width="50%" style="' . $txt_left . $bdr_rgt . $bdr_btm .'"><b>Alamat: </b>' . $rsHeader[0]['PAYTOADDRESS'] . '<br><br><b>Bank: </b> ' . $namabank. '
            <br><b>No Akaun Bank: </b> ' . $noakaun . '</th>-->
        </tr>
    </thead>
</table>
';

$pdf->writeHTML($txt, false, false, true, false, '');

$y1 = $pdf->GetY();

$txt ='
<table border="0" cellspacing="0" cellpadding="4" >
    <thead>
		 <tr>
            <th width="100%" style="' . $bdr_lft . $txt_left . $bdr_rgt . $bdr_btm .'"><b>Debit</b></th>
         
        </tr>
        <tr>
			<th width="15%" rowspan="2" style="' . $bdr_lft . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>Projek Kod</b></th>
            <th width="20%" rowspan="2" style="' . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>Bayar Kepada</b></th>
            <th width="22.5%" style="' . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>Maklumat Bank</b></th>
            <th width="7.5%" rowspan="2" style="' . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>Kod Akaun</b></th>
            <th width="25%" rowspan="2" style="' . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>Perkara</b></th>
            <th width="10%" rowspan="2" style="' . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>Jumlah</b></th>
        </tr>
		<tr>
			<th width="10%" style="' . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>Bank</b></th>
            <th width="12.5%" style="' . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>Akaun No</b></th>
        </tr>
    </thead>
</table>
';

$pdf->writeHTML($txt, false, false, true, false, '');

$txt ='';

foreach ($sqlDT as $dt) {
    $totalAmtDT += $dt['AMAUN'];

    $txt .= '
    <table border="0" cellspacing="0" cellpadding="2" >
        <tbody>
            <tr nobr="true">
				<th width="15%" style="' . $bdr_lft . $bdr_rgt . $txt_cntr . '">' . $dt['PROJECTCODE'] . '</th>
				<th width="20%" style="' . $bdr_rgt . $txt_cntr . '">' . $dt['PAYTO'] . '</th>
				<th width="10%" style="' . $bdr_rgt . $txt_cntr . '">' . $dt['NAMABANK'] . '</th>
				<th width="12.5%" style="' . $bdr_rgt . $txt_cntr . '">' . $dt['NOAKAUNBANK'] . '</th>
				<th width="7.5%" style="' . $bdr_rgt . $txt_cntr . '">' . $dt['KODAKAUN'] . '</th>
				<th width="25%" style="' . $bdr_rgt . $txt_left . '">' . $dt['PERIHAL'] . '</th>
				<th width="10%" style="' . $bdr_rgt . $txt_right . '">' . number_format($dt['AMAUN'], 2) . '</th>
            </tr>
        </tbody>
	</table>
';
    // echo '<pre>'; print_r($uniqueBUTIRANS);die();
}

$pdf->writeHTML($txt, false, false, true, false, '');

$y2 = $pdf->GetY();

if(($y2+$y2-$y1)>200){
    $txt ='
    <table border="0" cellspacing="0" cellpadding="4" >
        <thead>
            <tr>
                <th width="100%" style="' . $bdr_top .'"></th>
            
            </tr>
        </thead>
    </table>
    ';
    $pdf->writeHTML($txt, false, false, true, false, '');

    $pdf->AddPage('P', 'A4');
}else{
    // $txt ='
    // <table border="0" cellspacing="0" cellpadding="4" >
    //     <thead>
    //         <tr>
    //             <th width="100%" style="' . $bdr_top . $bdr_lft . $txt_left . $bdr_rgt .'"></th>
            
    //         </tr>
    //     </thead>
    // </table>
    // ';
    // $pdf->writeHTML($txt, false, false, true, false, '');
}

// var_dump($y1);
// var_dump($y2); die;

// $txt ='
// <table border="0" cellspacing="0" cellpadding="4" >
//     <thead>
       
// 		 <tr>
//             <th width="100%" style="' . $bdr_top . $bdr_lft . $txt_left . $bdr_rgt . $bdr_btm .'"></th>
         
//         </tr>
// 		 <tr>
//             <th width="100%" style="' . $bdr_lft . $txt_left . $bdr_rgt . $bdr_btm .'"><b>Kredit</b></th>
         
//         </tr>
//         <tr>
// 			<th width="15%" rowspan="2" style="' . $bdr_lft . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>Projek Kod</b></th>
//             <th width="20%" rowspan="2" style="' . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>Bayar Kepada</b></th>
//             <th width="20%" style="' . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>Maklumat Bank</b></th>
//             <th width="10%" rowspan="2" style="' . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>Kod Akaun</b></th>
//             <th width="25%" rowspan="2" style="' . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>Perkara</b></th>
//             <th width="10%" rowspan="2" style="' . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>Jumlah</b></th>
//         </tr>
// 		<tr>
// 			<th width="10%" style="' . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>Bank</b></th>
//             <th width="10%" style="' . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>Akaun No</b></th>
//         </tr>
//     </thead>
// </table>
// ';

$txt ='
<table border="0" cellspacing="0" cellpadding="4" >
    <thead>
		 <tr>
            <th width="100%" style="'. $bdr_top . $bdr_lft . $txt_left . $bdr_rgt . $bdr_btm .'"><b>Kredit</b></th>
         
        </tr>
        <tr>
			<th width="15%" rowspan="2" style="' . $bdr_lft . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>Projek Kod</b></th>
            <th width="20%" rowspan="2" style="' . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>Bayar Kepada</b></th>
            <th width="22.5%" style="' . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>Maklumat Bank</b></th>
            <th width="7.5%" rowspan="2" style="' . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>Kod Akaun</b></th>
            <th width="25%" rowspan="2" style="' . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>Perkara</b></th>
            <th width="10%" rowspan="2" style="' . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>Jumlah</b></th>
        </tr>
		<tr>
			<th width="10%" style="' . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>Bank</b></th>
            <th width="12.5%" style="' . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>Akaun No</b></th>
        </tr>
    </thead>
</table>
';
foreach ($sqlCR as $cr) {
    $totalAmtCR += $cr['AMAUN'];

    $txt .= '
    <table border="0" cellspacing="0" cellpadding="2" >
        <tbody>
            <tr nobr="true">
				<th width="15%" style="' . $bdr_lft . $bdr_rgt . $txt_cntr . '">' . $cr['PROJECTCODE'] . '</th>
				<th width="20%" style="' . $bdr_rgt . $txt_cntr . '">' . $cr['PAYTO'] . '</th>
				<th width="10%" style="' . $bdr_rgt . $txt_cntr . '">' . $cr['NAMABANK'] . '</th>
				<th width="12.5%" style="' . $bdr_rgt . $txt_cntr . '">' . $cr['NOAKAUNBANK'] . '</th>
				<th width="7.5%" style="' . $bdr_rgt . $txt_cntr . '">' . $cr['KODAKAUN'] . '</th>
				<th width="25%" style="' . $bdr_rgt . $txt_left . '">' . $cr['PERIHAL'] . '</th>
				<th width="10%" style="' . $bdr_rgt . $txt_right . '">' . number_format($cr['AMAUN'], 2) . '</th>
            </tr>
        </tbody>
	</table>
';
    // echo '<pre>'; print_r($uniqueBUTIRANS);die();
}

$txt .= '
    <table border="0" cellspacing="0" cellpadding="4" >
        <thead>
			<!--<tr>
				<th width="100%" style="' . $bdr_top . $bdr_lft . $txt_left . $bdr_rgt . $bdr_btm .'"></th>
			</tr>-->
            <tr >
				<th width="15%" style="' . $bdr_top . $bdr_lft . $txt_right . '"></th>
				<th width="15%" style="' . $bdr_top . $txt_right . '"><b>Total Debit:</b></th>
				<th width="20%" style="' . $bdr_top . $txt_left . '"><b>RM ' .  number_format($totalAmtDT, 2) . '</b></th>
				<th width="10%" style="' . $bdr_top . $txt_cntr . '"></th>
				<th width="15%" style="' . $bdr_top . $txt_right . '"><b>Total Kredit:</b></th>
				<th width="20%" style="' . $bdr_top . $txt_left . '"><b>RM ' . number_format($totalAmtCR, 2)  . '</b></th>
				<th width="5%" style="' . $bdr_top . $bdr_rgt . $txt_right . '"></th>
            </tr>
			 <tr>
				<th width="100%" style="' . $bdr_lft . $txt_left . $bdr_rgt .'"><b>Catatan:</b></th>
			</tr>
			<tr>
				<th width="100%" style="' . $bdr_lft . $txt_left . $bdr_rgt . $bdr_btm .'"></th>
			</tr>
        </thead>
	</table>
';
$pdf->writeHTML($txt, true, false, true, false, '');

if(PROJECT_TYPE=='tourism') {
	$pdf->SetY(220);
	$pdf->writeHTML('
		<table border="1" cellspacing="0" cellpadding="4" >
			<tbody>
				<tr nobr="true">
					<th width="5%" style="' . $bdr_lft . $bdr_btm . $txt_cntr . $bdr_top . '"><b>BIL.</b></th>
					<th width="95%" style="' . $bdr_lft . $bdr_rgt . $bdr_btm . $txt_cntr . $bdr_top . '"><b>TINDAKAN</b></th>
				</tr>
				<tr nobr="true">
					<th width="5%" style="' . $bdr_lft . $txt_cntr . $bdr_top .  '">1.</th>
					<th width="45%" style="' . $bdr_lft . $bdr_rgt . $txt_left . $bdr_top .  '">Disediakan Oleh: <b>' . strtoupper($workflow[0]['createdby_name']) . '</b><br>Jawatan : ' . strtoupper($workflow[0]['ssc_service_desc']) . '<br><i><span style="font-size:24px">Tarikh: ' . $workflow[0]['createddate'] . '<br>Masa: ' . $workflow[0]['createdtime'] . '<br><!--Catatan: ' . $workflow[0]['was_notes'] . '--></span></i></th>
					<th width="5%" style="' . $bdr_rgt . $txt_cntr . $bdr_top .  '">3.</th>
					<th width="45%" style="' . $bdr_rgt . $bdr_top .  '">Disemak Oleh: <b>' . strtoupper($workflow[4]['createdby_name']) . '</b><br>Jawatan : ' . strtoupper($workflow[4]['ssc_service_desc']) . '<br><i><span style="font-size:24px">Tarikh: ' . $workflow[4]['createddate'] . '<br>Masa: ' . $workflow[4]['createdtime'] . '<br><!--Catatan: ' . $workflow[4]['was_notes'] . '--></span></i></th>
				</tr>
				<tr nobr="true">
					<th width="5%" style="' . $bdr_lft . $txt_cntr . $bdr_btm .'">2.</th>
					<th width="45%" style="' . $bdr_lft . $bdr_rgt . $txt_left . $bdr_btm . '">Diperaku Oleh: <b>' . strtoupper($workflow[2]['createdby_name']) . '</b><br>Jawatan : ' . strtoupper($workflow[2]['ssc_service_desc']) . '<br><i><span style="font-size:24px">Tarikh: ' . $workflow[2]['createddate'] . '<br>Masa: ' . $workflow[2]['createdtime'] . '<br><!--Catatan: ' . $workflow[2]['was_notes'] . '--></span></i></th>
					<th width="5%" style="' . $bdr_rgt . $bdr_btm . $txt_cntr . '">4.</th>
					<th width="45%" style="' . $bdr_rgt . $bdr_btm . '">Diluluskan Oleh: <b>' . strtoupper($workflow[5]['createdby_name']) . '</b><br>Jawatan : ' . strtoupper($workflow[5]['ssc_service_desc']) . '<br><i><span style="font-size:24px">Tarikh: ' . $workflow[5]['createddate'] . '<br>Masa: ' . $workflow[5]['createdtime'] . '<br><!--Catatan: ' . $workflow[5]['was_notes'] . '--></span></i></th>
				</tr>
			</tbody>
		</table>
	', true, false, true, false, '');
}
else {
	// $pdf->AddPage('P', 'A4');
	$signature_new_page = 1;

	$label = [
		"ENTRY" => "Disediakan Oleh",
		"CHECK" => "Disemak Oleh",
		"ENDORSE" => "Diluluskan Oleh",
		"ENDORSED" => "Diluluskan Oleh",
		"RECEIVE" => "Diterima Oleh",
		"VERIFIED" => "Disahkan Oleh",
		"VERIFY" => "Disahkan Oleh",
		"APPROVED" => "Diluluskan Oleh",
		"APPROVE" => "Diluluskan Oleh",
	];

	// echo json_encode($workflow); die;
	for($row=0; $row<count($workflow); $row++) {
		$file = '../../../../upload/signature/'.$workflow[$row]['stf_staff_id'].'.png';
		if(file_exists($file)) {
			$resize = getimagesize($file)[0]>getimagesize($file)[1]?'width="40"':'height="20"';
			$file = '<img src="'.$file.'" '.$resize.'><br>';
		}
		else $file = '<p></p>';

		$rowtr .= '
			<tr>
				<th style="' . $bdr_lft . '">     '.$label[$workflow[$row]['was_status']].' : <br>     ' . $workflow[$row]['createddate'] . ' ' . $workflow[$row]['createdtime'] . '</th>
				<th style="' . $bdr_lft . '">     '.strtoupper($workflow[$row]['createdby_name']) . '<br>     ' . $workflow[$row]['ssc_service_desc'] . '</th>
				<th style="' . $bdr_rgt . '">     '.$file.'</th>
			</tr>
		';
	}

	$pdf->writeHTML('
		<table border="0.5" cellspacing="0" cellpadding="5" class="">
			<tr>
				<th width="50%" style="' . $bdr_lft . $bdr_rgt . $bdr_top . $bdr_btm . $txt_cntr . '">Tarikh</th>
				<th width="50%" style="' . $bdr_lft . $bdr_rgt . $bdr_top . $bdr_btm . $txt_cntr . '">Nama Pegawai</th>
			</tr>
		</table>
		<table border="0.5" cellspacing="0" cellpadding="0" class="">
			<tr>
				<th width="50%" style="' . $bdr_lft . '"></th>
				<th width="40%" style="' . $bdr_lft . '"></th>
				<th width="10%" style="' . $bdr_rgt . '"></th>
			</tr>
			'.$rowtr.'
		</table>
		<p></p><p></p><p></p><p></p>
	', true, false, true, false, '');
}

// SENARAI SEMAK UNTUK ARAHAN PEMBAYARAN

if(	count($senarai_semak) > 0){
	if(!$signature_new_page) $pdf->AddPage('P', 'A4');
	$pdf->setPrintFooter(false);
	$txt = '
		<!--<br pagebreak="true"/> -->
		<table border="0" cellspacing="0" cellpadding="1" >
			<thead>
				<tr id="">
					<th width="100%"  style="' . $txt_cntr . '"><u><b>SENARAI SEMAK UNTUK ARAHAN PEMBAYARAN</b></u></th>
				</tr>
			</thead>
		</table>
		<p></p>
		<table border="0" cellspacing="0" cellpadding="4" >
			<thead>
				<tr>
					<th width="12%" style="' . $bdr_top . $bdr_lft . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>KOD AKAUN</b></th>
					<th width="25%" style="' . $bdr_top . $bdr_lft . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>KETERANGAN AKAUN</b></th>
					<th width="45%" style="' . $bdr_top . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>PERKARA</b></th>
					<th width="06%" style="' . $bdr_top . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>ADA</b></th>
					<th width="06%" style="' . $bdr_top . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>TIADA</b></th>
					<th width="06%" style="' . $bdr_top . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>TB</b></th>
				</tr>
			</thead>
		</table>
	';

	foreach ($senarai_semak as $ss) {

		$txt .= '
		<table border="0" cellspacing="0" cellpadding="3" >
			<tbody>
				<tr nobr="true">
					<th width="12%" style="' .  $bdr_lft . $bdr_rgt . $txt_cntr . '">' . $ss['KODAKAUN'] . '</th>
					<th width="25%" style="' .  $bdr_lft . $bdr_rgt . $txt_left . '">' . $ss['KETERANGANAKAUN'] . '</th>
					<th width="45%" style="' .  $bdr_rgt . $txt_left . '"><u><b>' . $ss['PERKARA'] . '</b></u></th>
					<th width="06%" style="' .  $bdr_rgt . $txt_cntr . '"></th>
					<th width="06%" style="' .  $bdr_rgt . $txt_cntr . '"></th>
					<th width="06%" style="' .  $bdr_rgt . $txt_cntr . '"></th>
				</tr>	
		';
						
				$checklist = executeQueryV2("SELECT
													cad_sequence_no SEQ,
													CAD.cad_checklist CHECKLIST
												FROM " . DB2 . ".checklist_ap_details CAD,
												" . DB2 . ".checklist_ap_master CAM
												WHERE CAM.cam_checklist_id = CAD.cam_checklist_id
												AND CAM.cam_checklist_id = ?
												ORDER BY cad_sequence_no ASC"
												, [$ss['cam_checklist_id']]);
				
				foreach ($checklist as $cc) {
					
					$txt .= '
					<tr nobr="true">
						<th width="12%" style="' . $bdr_lft . $bdr_rgt . '"></th>
						<th width="25%" style="' . $bdr_rgt . '"></th>
						<th width="03%" style="' . $txt_left . '">'. numberToRoman($cc['SEQ']) .'</th>
						<th width="42%" style="' . $bdr_rgt . $txt_left . '"> ' . $cc['CHECKLIST'] . '</th>
						<th width="06%" style="' . $bdr_rgt . $txt_cntr . '"><img src='.$check.'></th>
						<th width="06%" style="' . $bdr_rgt . $txt_cntr . '"><img src='.$check.'></th>
						<th width="06%" style="' . $bdr_rgt . $txt_cntr . '"><img src='.$check.'></th>
					</tr>
					';
				}
				$txt .= '			
			</tbody>
		</table>
	';
	}
	$txt .= '<table><tr nobr="true"><th width="100%" style="' . $bdr_top . '"></th></tr></table>	';
	$pdf->writeHTML($txt, true, false, true, false, '');
	
}


// $txt .= '
//     <table border="0" cellspacing="0" cellpadding="4" >
//         <tbody>
//             <tr nobr="true">
//                 <th width="5%" style="' . $bdr_lft . $bdr_btm . $txt_cntr . $bdr_top . '"><b>BIL.</b></th>
// 				<th width="95%" style="' . $bdr_lft . $bdr_rgt . $bdr_btm . $txt_cntr . $bdr_top . '"><b>TINDAKAN</b></th>
// 				<!--<th width="50%" style="' . $bdr_btm . $txt_cntr . $bdr_rgt . $bdr_top . '"><b>Jabatan Bendahari</b></th>-->
//             </tr>
//             <tr nobr="true">
//                 <th width="5%" style="' . $bdr_lft . $txt_cntr . $bdr_top .  '">1.</th>
//                 <th width="45%" style="' . $bdr_lft . $bdr_rgt . $txt_left . $bdr_top .  '">Di Sediakan Oleh: <b>' . strtoupper($workflow[0]['createdby_name']) . '</b><br>Jawatan : ' . strtoupper($workflow[0]['ssc_service_desc']) . '<br><i><span style="font-size:24px">Tarikh: ' . $workflow[0]['createddate'] . '<br>Masa: ' . $workflow[0]['createdtime'] . '<br><!--Catatan: ' . $workflow[0]['was_notes'] . '--></span></i></th>
// 				<th width="5%" style="' . $bdr_rgt . $txt_cntr . $bdr_top .  '">3.</th>
// 				<th width="45%" style="' . $bdr_rgt . $bdr_top .  '">Di Semak Oleh: <b>' . strtoupper($workflow[4]['createdby_name']) . '</b><br>Jawatan : ' . strtoupper($workflow[4]['ssc_service_desc']) . '<br><i><span style="font-size:24px">Tarikh: ' . $workflow[4]['createddate'] . '<br>Masa: ' . $workflow[4]['createdtime'] . '<br><!--Catatan: ' . $workflow[4]['was_notes'] . '--></span></i></th>
//             </tr>
//             <tr nobr="true">
//                 <th width="5%" style="' . $bdr_lft . $txt_cntr . $bdr_btm .'">2.</th>
// 				 <th width="45%" style="' . $bdr_lft . $bdr_rgt . $txt_left . $bdr_btm . '">Di Peraku Oleh: <b>' . strtoupper($workflow[2]['createdby_name']) . '</b><br>Jawatan : ' . strtoupper($workflow[2]['ssc_service_desc']) . '<br><i><span style="font-size:24px">Tarikh: ' . $workflow[2]['createddate'] . '<br>Masa: ' . $workflow[2]['createdtime'] . '<br><!--Catatan: ' . $workflow[2]['was_notes'] . '--></span></i></th>
// 				 <th width="5%" style="' . $bdr_rgt . $bdr_btm . $txt_cntr . '">4.</th>
// 				<th width="45%" style="' . $bdr_rgt . $bdr_btm . '">Diluluskan Oleh: <b>' . strtoupper($workflow[5]['createdby_name']) . '</b><br>Jawatan : ' . strtoupper($workflow[5]['ssc_service_desc']) . '<br><i><span style="font-size:24px">Tarikh: ' . $workflow[5]['createddate'] . '<br>Masa: ' . $workflow[5]['createdtime'] . '<br><!--Catatan: ' . $workflow[5]['was_notes'] . '--></span></i></th>
// 			</tr>
//             <!--<tr>
// 				<th width="100%" style="' . $bdr_lft . $bdr_rgt . $txt_left . $bdr_btm .'"><b>Peringatan Penting :</b>
//                     <ol>
//                         <li>Bil/Invois telah disahkan</li>
//                         <li>Cop tarikh penerimaan invois telah diturunkan</li>
//                         <li>Perakuan pembekal di PO telah dicop dan ditandatangani</li>
//                         <li>Nama dan alamat di bil/invois sama dengan PO</li>
//                         <li>Terimaan barang telah dilakukan bagi bekalan/perkhidmatan menggunakan PO.</li>
//                         <li>Ruang Perihal Bayaran/Penjelasan juga perlu diisi jika terdapat perbezaan harga diantara bil dan PO</li>
//                         <li>Sila sediakan laporan berasingan bagi bayaran berkelompok.</li>
//                     </ol>
//                 </th>
// 			</tr>-->
// 		</tbody>
//     </table>
//     <!-- <br pagebreak="true"/> -->
// ';


$pdf->Output('Daftar Akaun Pemiutang (PDF).pdf', 'I');
<?php

error_reporting(E_ERROR | E_PARSE);

include('../../../../system_prerequisite.php');
require_once('../../../../tools/tcpdf/config/tcpdf_config_alt.php');
require_once('../../../../tools/tcpdf/tcpdf.php');
setlocale(LC_ALL, "ms_MY");

function numberToRoman($number) {
    $map = array('M' => 1000, 'CM' => 900, 'D' => 500, 'CD' => 400, 'C' => 100, 'XC' => 90, 'L' => 50, 'XL' => 40, 'X' => 10, 'IX' => 9, 'V' => 5, 'IV' => 4, 'I' => 1);
    $returnValue = '';
    while ($number > 0) {
        foreach ($map as $roman => $int) {
            if($number >= $int) {
                $number -= $int;
                $returnValue .= $roman;
                break;
            }
        }
    }
    return $returnValue;
}

$brID = $_POST['id'];

// ========================================================================== START SQL FOR ATTACHMENT ========================================================
$sqlAttachment =    "SELECT
	                    bd.bim_bills_id seq,
                        blm.bim_payto_id IDPENERIMA,
                        blm.bim_payto_name NAMAPENERIMA,
                        CONCAT_WS(' - ', bd.bid_payto_id , bd.bid_payto_name) NAMAPENERIMA2,
                        bid_trans_type TRANS,
                        fty_fund_type FUNDTYPE,
                        at_activity_code ACTIVITYKOD,
                        bd.oun_code PTJ,
                        bd.ccr_costcentre COSTCENTER,
                        acm_acct_code KODAKAUN,
                        vsa_bank_accno NOAKAUN,
                        CONCAT_WS(' - ', bd.vsa_vendor_bank , bm.bnm_bank_desc) BANK,
                        bid_amt AMOUNT,
                        blm.bim_payto_type VENDORTYPE,
                        if(bd.bid_reference, bd.bid_reference, blm.bim_cust_invoice_no) INVOICENO,
                        bim_status INVOICESTATUS,
                        bid_factoring_type FACTORINGTYPE,
                        bid_factoring_id FACTORINGPAYTOID,
                        bid_factoring_name FACTORINGNAME ,
                        bid_fact_bank_name BANKID,
                        bm2.bnm_bank_desc BANKNAME,
                        bid_fact_bank_acctno ACCOUNTNO,
                        case 
							when bid_fact_bank_acctno is null then vsa_bank_accno
                            when bid_fact_bank_acctno is not null then bid_fact_bank_acctno
                        end MAKLUMATAKAUN,
                        case 
							when bid_fact_bank_name is null then CONCAT_WS(' - ', bd.vsa_vendor_bank , bm.bnm_bank_desc)
                            when bid_fact_bank_name is not null then CONCAT_WS(' - ', bid_fact_bank_name , bm2.bnm_bank_desc) 
                        end MAKLUMATBANK

                    FROM " . DB2 . ".bills_details bd
                    LEFT JOIN " . DB2 . ".bills_master blm on blm.bim_bills_id = bd.bim_bills_id
                    LEFT JOIN " . DB2 . ".bank_master bm on bm.bnm_bank_code = bd.vsa_vendor_bank
                    LEFT JOIN " . DB2 . ".bank_master bm2 on bm2.bnm_bank_code = bd.bid_fact_bank_name

                    where bd.bim_bills_id = ?
                    AND bid_trans_type = 'DT'
                    ";
$rsAttachment = executeQueryV2($sqlAttachment, [$brID]);

$nkcheckfactoring = $rsAttachment[0]['FACTORINGPAYTOID'];
$nkcheckfactoring2 = $rsAttachment[1]['FACTORINGPAYTOID'];

/*$factoring = executeQueryV2("SELECT DISTINCT
	                
                        bid_factoring_type FACTORINGTYPE,
                        CONCAT_WS(' - ',bid_factoring_id,bid_factoring_name) FACTORINGNAME,
                        bid_fact_bank_name BANKID,
                        bm2.bnm_bank_desc BANKNAME,
                        bid_fact_bank_acctno ACCOUNTNO,
                        case 
							when bid_fact_bank_acctno is null then vsa_bank_accno
                            when bid_fact_bank_acctno is not null then bid_fact_bank_acctno
                        end MAKLUMATAKAUN,
                        case 
							when bid_fact_bank_name is null then CONCAT_WS(' - ', bd.vsa_vendor_bank , bm.bnm_bank_desc)
                            when bid_fact_bank_name is not null then CONCAT_WS(' - ', bid_fact_bank_name , bm2.bnm_bank_desc) 
                        end MAKLUMATBANK

                    FROM " . DB2 . ".bills_details bd
                    LEFT JOIN " . DB2 . ".bills_master blm on blm.bim_bills_id = bd.bim_bills_id
                    LEFT JOIN " . DB2 . ".bank_master bm on bm.bnm_bank_code = bd.vsa_vendor_bank
                    LEFT JOIN " . DB2 . ".bank_master bm2 on bm2.bnm_bank_code = bd.bid_fact_bank_name

                    where bd.bim_bills_id = ?
                    AND bid_trans_type = 'DT'
                    AND bid_factoring_id IS NOT NULL AND bid_factoring_id <> ''",[$brID])[0];*/
					
$factoring = executeQueryV2("SELECT DISTINCT
                        bid_factoring_type FACTORINGTYPE,
                        CONCAT_WS(' - ',bid_factoring_id,bid_factoring_name) FACTORINGNAME,
                        bid_fact_bank_name BANKID,
                        bm2.bnm_bank_desc BANKNAME,
                        bid_fact_bank_acctno ACCOUNTNO,
						bid_fact_bank_acctno MAKLUMATAKAUN,
						CONCAT_WS(' - ', bid_fact_bank_name , bm2.bnm_bank_desc)  MAKLUMATBANK
                    FROM " . DB2 . ".bills_details bd
                    LEFT JOIN " . DB2 . ".bills_master blm on blm.bim_bills_id = bd.bim_bills_id
                    LEFT JOIN " . DB2 . ".bank_master bm on bm.bnm_bank_code = bd.vsa_vendor_bank
                    LEFT JOIN " . DB2 . ".bank_master bm2 on bm2.bnm_bank_code = bd.bid_fact_bank_name

                    where bd.bim_bills_id = ?
                    AND bid_trans_type = 'DT'
                    AND bid_factoring_id IS NOT NULL AND bid_factoring_id <> ''",[$brID])[0];
					
$PTJ = executeQueryV2("SELECT DISTINCT
						bid_line_no, oun_desc
                    FROM " . DB2 . ".bills_details bd
                    LEFT JOIN " . DB2 . ".organization_unit oun 
					on bd.oun_code = oun.oun_code
                    where bd.bim_bills_id = ?
                    AND bid_trans_type = 'DT'
                    AND oun_desc IS NOT NULL
                    ORDER BY bid_line_no ASC
                    LIMIT 1",[$brID])[0];

$sqlHeader =    "SELECT DISTINCT
                    CASE 
                        -- WHEN bim_system_id = 'ACCR_PR' THEN BM.rqm_requisition_no
                        WHEN bim_system_id = 'ACCR_PO' THEN RQM.rqm_requisition_no
                        ELSE BM.rqm_requisition_no
                    END NOPRE,
                    BM.pom_order_no NOPOR,
                    bim_cust_invoice_no NOINVOIS,
                    BM.bim_bills_no NOBILLS,
                    DATE_FORMAT(bim_cust_invoice_date, '%d/%m/%Y') TARIKHINVOIS,
                    DATE_FORMAT(BM.createddate, '%d/%m/%Y') TARIKHVOUCHER,
                    TIME_FORMAT(BM.createddate, '%r') MASAVOUCHER,
                    CONCAT_WS(' - ', bim_payto_id, bim_payto_name) PENERIMA,
                    bid_payto_name BAYARKEPADA,
                    BM.grm_receive_no GRNWPN,
					(SELECT oun.oun_desc FROM " . DB2 . ".organization_unit oun WHERE oun.oun_code = BM.oun_code AND oun_status = 1) PTJ,
                    CASE
						WHEN bim_payto_type = 'A' AND bim_payto_address IS NULL THEN (SELECT CONCAT_WS(' ', sdd_address1, sdd_address2, sdd_address3, sdd_pcode, sdd_city, sdd_state) FROM " . DB2 . ".student_address WHERE std_student_id = bim_payto_id)
						WHEN bim_payto_type = 'B' AND bim_payto_address IS NULL THEN (SELECT CONCAT_WS(' ', sa_address1, sa_address2, sa_address3, sa_pcode, sa_city, sa_state) FROM " . DB2 . ".staff_address WHERE sa_address_type = 1 AND stf_staff_id = bim_payto_id)
						WHEN bim_payto_type = 'C' AND bim_payto_address IS NULL THEN (SELECT CONCAT_WS(' ', vcs_addr1, vcs_addr2, vcs_addr3) FROM " . DB2 . ".vend_customer_supplier WHERE vcs_iscreditor = 'Y' AND vcs_vendor_code = bim_payto_id)
						WHEN bim_payto_type = 'D' AND bim_payto_address IS NULL THEN (SELECT CONCAT_WS(' ', vcs_addr1, vcs_addr2, vcs_addr3) FROM " . DB2 . ".vend_customer_supplier WHERE vcs_isdebtor = 'Y' AND vcs_vendor_code = bim_payto_id)
						WHEN bim_payto_type = 'E' AND bim_payto_address IS NULL THEN (SELECT CONCAT_WS(' ', spn_address1, spn_address2, spn_city, spn_postcode, spn_state) FROM " . DB2 . ".sponsor WHERE spn_sponsor_code = bim_payto_id)
						WHEN bim_payto_type = 'F' AND bim_payto_address IS NULL THEN (SELECT CONCAT_WS(' ', iit_address1, iit_address2, iit_address3, iit_pcode, iit_city, lde_description) FROM " . DB2 . ".investment_institution, " . DB2 . ".lookup_details WHERE iit_inst_code = bim_payto_id AND lma_code_name='state' AND lde_value = iit_state)
						WHEN bim_payto_type = 'G' AND bim_payto_address IS NULL THEN (SELECT CONCAT_WS(' ', vcs_addr1, vcs_addr2, vcs_addr3) FROM " . DB2 . ".vend_customer_supplier WHERE vcs_vendor_bank !='' AND vcs_vendor_bank IS NULL AND vcs_vendor_code = bim_payto_id)
						ELSE bim_payto_address
                    END PAYTOADDRESS,
                    bim_payto_type TYPEPAYTO,
                    UPPER(bim_bills_desc) BUTIRANITEM,
                    CASE
                        WHEN bim_payee_count = 'I' THEN vsa_bank_accno
                        WHEN bim_payee_count = 'K' THEN 'SEPERTI DILAMPIRAN'
                    END NOAKAUNBANK,
                    CASE
                        WHEN bim_payee_count = 'I' THEN CONCAT_WS(' - ', BD.vsa_vendor_bank, BMS.bnm_bank_desc)
                        WHEN bim_payee_count = 'K' THEN 'SEPERTI DILAMPIRAN'
                    END NAMABANK,
                    BD.ccr_costcentre PUSATKOS,
                    BD.fty_fund_type FUNDTYPE,
                    vma_vch_status STATUSVOUCHER,
                    BD.acm_acct_code ACCOUNTCODE,
                    ifnull(RQM1.rqm_agg_no, RQM.rqm_agg_no) NOAGG,
                    bim_conversion_rate,
                    bim_currency_unit,
                    bim_currency_code,
                    bim_ent_amt,
                    bim_system_id
                FROM " . DB2 . ".bills_master BM
                JOIN  " . DB2 . ".bills_details BD ON BM.bim_bills_id = BD.bim_bills_id
                LEFT JOIN  " . DB2 . ".voucher_details VD ON BM.bim_bills_no = VD.bim_bills_no
                LEFT JOIN  " . DB2 . ".voucher_master VM ON VD.vma_voucher_id = VM.vma_voucher_id
                LEFT JOIN  " . DB2 . ".bank_master BMS ON BMS.bnm_bank_code = BD.vsa_vendor_bank
				LEFT JOIN  " . DB2 . ".purchase_order_master POM on BM.pom_order_no=POM.pom_order_no
                LEFT JOIN  " . DB2 . ".purchase_order_details POD on POM.pom_order_id=POD.pom_order_id
                LEFT JOIN  " . DB2 . ".requisition_master RQM ON POD.rqm_requisition_no = RQM.rqm_requisition_no
                LEFT JOIN  " . DB2 . ".requisition_master RQM1 ON BM.rqm_requisition_no = RQM1.rqm_requisition_no
                WHERE BM.bim_bills_id = ?
		        ";
$rsHeader = executeQueryV2($sqlHeader, [$brID]);

// $workflow = executeQueryV2("SELECT was_status, was_notes, was.createdby, DATE_FORMAT(was.createddate, '%d/%m/%Y') createddate, 
//                                 DATE_FORMAT(was.createddate, '%r') createdtime, was_extended_field->>'$.createdby_name' createdby_name,
//                                 was_sequence, ssc_service_desc

//                     FROM ".DB2.".wf_application_status was
//                     LEFT JOIN ".DB2.".staff stf ON stf.stf_ad_username = was.createdby
//                     LEFT JOIN ".DB2.".staff_service ss ON ss.stf_staff_id = stf.stf_ad_username AND ss.stf_staff_id = stf.stf_staff_id
//                     LEFT JOIN ".DB2.".service_scheme sc ON (ss.sts_jobcode=sc.ssc_service_code OR ssc_service_code = was_createdby_position_code)
//                     WHERE was_application_id = ? 
//                     AND was_workflow_code = 'BILLREG_AP'
//                     ORDER BY was_sequence asc", [$rsHeader[0]['NOBILLS']]);

// $workflow = executeQueryV2("SELECT 'aktif' was_status, 'lala' was_notes, 'lili' createdby, '1235' createddate, 
//                                 '1235 6' createdtime, 'smkdas' createdby_name,
//                                 '78' was_sequence, 'sdasd' ssc_service_desc", []);

$_POST['bill_no'] = $rsHeader[0]['NOBILLS'];

$no_siri = executeQueryV2("SELECT row_num FROM (
							SELECT 
							   bim_bills_no, 
							   bim_bills_id,
							  LPAD(ROW_NUMBER() OVER (
								  PARTITION BY substring(bim_bills_no,-4,2)
								  ORDER BY substring(bim_bills_no,-4,4) ASC
							   ) ,4, 0)  row_num
							FROM 
							   " . DB2 . ".bills_master
							WHERE
							bim_bills_no IS NOT NULL AND 
							bim_extended_field->>'$.isMigration' IS NULL
							AND substring(bim_bills_no,-4,2) = substring(?,-4,2)
							ORDER BY substring(bim_bills_no,-4,4) ASC)xx WHERE bim_bills_no = ?",
							[$rsHeader[0]['NOBILLS'],$rsHeader[0]['NOBILLS']])[0]['row_num'];
							
$GLOBALS['no_siri'] = strtoupper($no_siri);

$workflow = $_POST['workflow'] = executeQueryV2("
	SELECT
		stf.stf_staff_id,
		was_status, was_notes, was.createdby, DATE_FORMAT(was.createddate, '%d/%m/%Y') createddate, 
		DATE_FORMAT(was.createddate, '%r') createdtime, was_extended_field->>'$.createdby_name' createdby_name,
		was_sequence, ssc_service_desc
	FROM
		".DB2.".wf_application_status was
		LEFT JOIN ".DB2.".staff stf ON stf.stf_ad_username = was.createdby
		LEFT JOIN ".DB2.".staff_service ss ON ss.stf_staff_id = stf.stf_ad_username AND ss.stf_staff_id = stf.stf_staff_id
		LEFT JOIN ".DB2.".service_scheme sc ON (ss.sts_jobcode=sc.ssc_service_code OR ssc_service_code = was_createdby_position_code)
	WHERE
		was_application_id = ? 
		AND was_workflow_code = 'BILLREG_AP'
	ORDER BY was_sequence asc
", [$_POST['bill_no']]);

class MYPDF extends TCPDF {
	public function Header() {

	}
	public function Footer() {
		$this->SetFont('helvetica', '', 8);
		$tDate = date('d/m/Y');
		$tHour = date("h:i:s A");

		$this->writeHTML('
			<table border="0" cellspacing="0" cellpadding="0">
				<tr>
					<td></td>
					<td align="center">'.($this->getAliasNumPage() . '/' . $this->getAliasNbPages()).'</td>
					<td align="right">'.('Tarikh: '.$tDate.'    Masa: '.$tHour).'</td>
				</tr>
			</table>
		', true, false, true, false, '');
	}
}

$pdf = new MYPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
$convertText = new NumberFormatter("ms_MS", NumberFormatter::SPELLOUT);

$pdf->SetCreator(PDF_CREATOR);
$pdf->SetTitle('DAFTAR AKAUN PEMIUTANG (PDF)');
$pdf->SetMargins(PDF_MARGIN_LEFT-10, PDF_MARGIN_TOP-10, PDF_MARGIN_RIGHT-10);
$pdf->SetFooterMargin(20);
$pdf->SetAutoPageBreak(true, 20);
$pdf->SetFont('helvetica', '', 8);
$pdf->AddPage('P', 'A4');

$sqlDT = executeQueryV2("SELECT 
                    bid_trans_type JENISTRANSAKSI,
                    bid_amt AMAUN,
                    CASE 
                        -- WHEN bim_system_id = 'ACCR_PR' THEN BM.rqm_requisition_no
                        WHEN bim_system_id = 'ACCR_PO' THEN CONCAT_WS(' - ', RD.itm_item_code, (SELECT itm_item_desc FROM " . DB2 . ".item_main IM WHERE IM.itm_item_code = RD.itm_item_code))
                        ELSE CONCAT_WS(' - ', RD2.itm_item_code, (SELECT itm_item_desc FROM " . DB2 . ".item_main IM WHERE IM.itm_item_code = RD2.itm_item_code))
                    END KODITEM,
					BD.fty_fund_type FUND,
					BD.ccr_costcentre COSTCENTER,
					CONCAT_WS('-',BD.fty_fund_type,BD.at_activity_code,BD.oun_code,BD.ccr_costcentre) PROJECTCODE,
					BD.acm_acct_code KODAKAUN,
					(SELECT acm.acm_acct_desc FROM " . DB2 . ".account_main acm WHERE acm.acm_acct_code = BD.acm_acct_code) PERIHAL,
                    CONCAT_WS('-', BD.fty_fund_type, BD.at_activity_code, BD.oun_code, BD.ccr_costcentre, BD.cpa_project_no, BD.acm_acct_code) KODDETAIL,
					BD.cpa_project_no PROJEKNO,
					CONCAT_WS(' - ',bid_payto_id,bid_payto_name) PAYTO,
					vsa_bank_accno NOAKAUNBANK,
					-- CONCAT_WS(' - ', BD.vsa_vendor_bank, BMS.bnm_bank_desc) NAMABANK
                    BD.vsa_vendor_bank NAMABANK
                    
                FROM " . DB2 . ".bills_master BM
                JOIN  " . DB2 . ".bills_details BD ON BM.bim_bills_id = BD.bim_bills_id
                -- LEFT JOIN  " . DB2 . ".voucher_details VD ON BM.bim_bills_no = VD.bim_bills_no
                -- LEFT JOIN  " . DB2 . ".voucher_master VM ON VD.vma_voucher_id = VM.vma_voucher_id
                LEFT JOIN  " . DB2 . ".bank_master BMS ON BMS.bnm_bank_code = BD.vsa_vendor_bank
				LEFT JOIN  " . DB2 . ".purchase_order_master POM on BM.pom_order_no=POM.pom_order_no
                LEFT JOIN  " . DB2 . ".purchase_order_details POD on POM.pom_order_id=POD.pom_order_id AND POD.pod_line_no = BD.pom_order_lineno
                LEFT JOIN  " . DB2 . ".requisition_master RQM ON POD.rqm_requisition_no = RQM.rqm_requisition_no
                LEFT JOIN " . DB2 . ".requisition_details RD ON RD.rqm_requisition_id = RQM.rqm_requisition_id AND RD.acm_acct_code = BD.acm_acct_code AND RD.rqd_line_no = BD.pom_order_lineno
                LEFT JOIN  " . DB2 . ".requisition_master RQM1 ON BM.rqm_requisition_no = RQM1.rqm_requisition_no
                LEFT JOIN " . DB2 . ".requisition_details RD2 ON RD2.rqm_requisition_id = RQM1.rqm_requisition_id AND RD2.acm_acct_code = BD.acm_acct_code AND RD2.rqd_line_no = BD.pom_order_lineno
                WHERE BM.bim_bills_id = ?
				AND bid_trans_type = 'DT'
				ORDER BY bid_trans_type DESC"
		        , [$brID]);

$sqlCR=    executeQueryV2("SELECT 
                    bid_trans_type JENISTRANSAKSI,
                    bid_amt AMAUN,
                    CASE 
                        -- WHEN bim_system_id = 'ACCR_PR' THEN BM.rqm_requisition_no
                        WHEN bim_system_id = 'ACCR_PO' THEN CONCAT_WS(' - ', RD.itm_item_code, (SELECT itm_item_desc FROM " . DB2 . ".item_main IM WHERE IM.itm_item_code = RD.itm_item_code))
                        ELSE CONCAT_WS(' - ', RD2.itm_item_code, (SELECT itm_item_desc FROM " . DB2 . ".item_main IM WHERE IM.itm_item_code = RD2.itm_item_code))
                    END KODITEM,
					BD.fty_fund_type FUND,
					BD.ccr_costcentre COSTCENTER,
					CONCAT_WS('-',BD.fty_fund_type,BD.at_activity_code,BD.oun_code,BD.ccr_costcentre) PROJECTCODE,
					BD.acm_acct_code KODAKAUN,
					(SELECT acm.acm_acct_desc FROM " . DB2 . ".account_main acm WHERE acm.acm_acct_code = BD.acm_acct_code) PERIHAL,
                    CONCAT_WS('-', BD.fty_fund_type, BD.at_activity_code, BD.oun_code, BD.ccr_costcentre, BD.cpa_project_no, BD.acm_acct_code) KODDETAIL,
					BD.cpa_project_no PROJEKNO,
					CONCAT_WS(' - ',bid_payto_id,bid_payto_name) PAYTO,
					vsa_bank_accno NOAKAUNBANK,
					-- CONCAT_WS(' - ', BD.vsa_vendor_bank, BMS.bnm_bank_desc) NAMABANK
                    BD.vsa_vendor_bank NAMABANK
                    
                FROM " . DB2 . ".bills_master BM
                JOIN  " . DB2 . ".bills_details BD ON BM.bim_bills_id = BD.bim_bills_id
                -- LEFT JOIN  " . DB2 . ".voucher_details VD ON BM.bim_bills_no = VD.bim_bills_no
                -- LEFT JOIN  " . DB2 . ".voucher_master VM ON VD.vma_voucher_id = VM.vma_voucher_id
                LEFT JOIN  " . DB2 . ".bank_master BMS ON BMS.bnm_bank_code = BD.vsa_vendor_bank
				LEFT JOIN  " . DB2 . ".purchase_order_master POM on BM.pom_order_no=POM.pom_order_no
                LEFT JOIN  " . DB2 . ".purchase_order_details POD on POM.pom_order_id=POD.pom_order_id AND POD.pod_line_no = BD.pom_order_lineno
                LEFT JOIN  " . DB2 . ".requisition_master RQM ON POD.rqm_requisition_no = RQM.rqm_requisition_no
                LEFT JOIN " . DB2 . ".requisition_details RD ON RD.rqm_requisition_id = RQM.rqm_requisition_id AND RD.acm_acct_code = BD.acm_acct_code AND RD.rqd_line_no = BD.pom_order_lineno
                LEFT JOIN  " . DB2 . ".requisition_master RQM1 ON BM.rqm_requisition_no = RQM1.rqm_requisition_no
                LEFT JOIN " . DB2 . ".requisition_details RD2 ON RD2.rqm_requisition_id = RQM1.rqm_requisition_id AND RD2.acm_acct_code = BD.acm_acct_code AND RD2.rqd_line_no = BD.pom_order_lineno
                WHERE BM.bim_bills_id = ?
				AND bid_trans_type = 'CR'
				ORDER BY bid_trans_type DESC"
		        , [$brID]);

//SENARAI SEMAK UNTUK ARAHAN PEMBAYARAN

$senarai_semak=    executeQueryV2("SELECT 
					BM.bim_bills_id,
                    BD.acm_acct_code KODAKAUN,
					(SELECT acm.acm_acct_desc FROM " . DB2 . ".account_main acm WHERE acm.acm_acct_code = BD.acm_acct_code) KETERANGANAKAUN  ,
                    CAM.cam_purpose PERKARA,
                    GROUP_CONCAT(CONCAT_WS('. ',cad_sequence_no,CAD.cad_checklist) SEPARATOR '<br>')  CHECKLIST,
					CAM.cam_checklist_id
                FROM " . DB2 . ".bills_master BM
                JOIN  " . DB2 . ".bills_details BD ON BM.bim_bills_id = BD.bim_bills_id
                JOIN " . DB2 . ".checklist_ap_master CAM ON BD.acm_acct_code = CAM.acm_acct_code 
                JOIN " . DB2 . ".checklist_ap_details CAD ON CAM.cam_checklist_id = CAD.cam_checklist_id
                WHERE BM.bim_bills_id = ?
				AND 
                bid_trans_type = 'DT'
                GROUP BY BD.acm_acct_code
				ORDER BY bid_line_no,cad_sequence_no ASC"
		        , [$brID]);



$check = '"../../../../custom/report/senarai/AccountPayable/uncheckbox.jpg" height="8"';
				
				
$systemid = $rsHeader[0]['bim_system_id'];
if($systemid == 'PETTY_CASH'){
    //nak dptkan nama bank
    $sqlnamabank = "SELECT concat_ws(' - ', bnm_bank_code, bnm_bank_desc) namabank FROM " . DB2 . ".bank_master WHERE bnm_bank_code = '40'";
    $rsnamabank = executeQueryV2($sqlnamabank)[0]['namabank'];

    $namabank =  $rsnamabank;
    $noakaun = '0000';

}
else {
    $namabank = $rsHeader[0]['NAMABANK'];
    $noakaun = $rsHeader[0]['NOAKAUNBANK'];
}

$org = executeQueryV2("SELECT org_desc FROM ".DB2.".organization WHERE org_status= 1")[0]['org_desc'];

$bdr_top    = 'border-top-style:1;';
$bdr_btm    = 'border-bottom-style:1;';
$bdr_lft    = 'border-left-style:1;';
$bdr_rgt    = 'border-right-style:1;';
$txt_cntr    = "text-align:center;";
$txt_right    = "text-align:right;";
$txt_left    = "text-align:left;";

$txt = '

    <table border="0" cellspacing="0" cellpadding="1" >
		<thead>
			<tr id="head1">
                '.(PROJECT_TYPE=='maips'?'
                    <th width="20%" rowspan="3" style="' . $bdr_lft . $bdr_rgt . $bdr_top . $txt_cntr . '"><br><br><img src="../../../../upload/logo/logo_project.jpg" height="60"></th>
                ':'
                    <th width="20%" rowspan="3" style="' . $bdr_lft . $bdr_rgt . $bdr_top . $txt_cntr . '"><br><br><img src="../../../../upload/logo/logo_project.jpg" height="40"></th>
                ').'
                    <th width="80%" style="' . $bdr_rgt . $bdr_top . $txt_cntr . ' font-size:40px"><br><br><b>'.$org.'</b></th>

			</tr>
			<tr id="head3">
				<th width="80%" style="' . $bdr_rgt . $txt_cntr . 'font-size:40px"><b>DAFTAR AKAUN PEMIUTANG</b></th>
			</tr>
			<tr id="head2">
				<th width="80%" style="' . $bdr_rgt . $txt_cntr . ' font-size:20px"></th>
			</tr>
		</thead>
	</table>
';

$pdf->writeHTML($txt, false, false, true, false, '');

if(!!$rsHeader[0]['bim_conversion_rate'] && !!$rsHeader[0]['bim_currency_unit']){
    $dataAppend = $rsHeader[0]['bim_conversion_rate'].' / '.$rsHeader[0]['bim_currency_unit'].' Unit   ';
    $dataAppend2 = number_format($rsHeader[0]['bim_ent_amt'], 2).' ('.$rsHeader[0]['bim_currency_code'].')';
}

if(!!$rsHeader[0]['bim_currency_code']){
    $fieldAppend1 = 'Kadar Pertukaran: ';
    $dataAppend = $rsHeader[0]['bim_conversion_rate'].' / '.$rsHeader[0]['bim_currency_unit'].' Unit   ';
    
    $fieldAppend2 = 'Jumlah($): ';
    $dataAppend2 = number_format($rsHeader[0]['bim_ent_amt'], 2).' ('.$rsHeader[0]['bim_currency_code'].')';
}

$txt ='
<table border="0" cellspacing="0" cellpadding="4" >
    <thead>
        <tr>
            <th width="20%" style="' . $bdr_lft . $txt_left . $bdr_top . '"><b>No APN: </b></th>
            <th width="30%" style="' .  $bdr_rgt . $txt_left . $bdr_top . '">' . $rsHeader[0]['NOBILLS'] . '</th>
            <th width="20%" style="' . $txt_left . $bdr_top . '"><b>No PRE: </b></th>
            <th width="30%" style="' . $bdr_rgt . $txt_left . $bdr_top . '">' . $rsHeader[0]['NOPRE'] . '</th>
        </tr>
		<tr>
            <th width="20%" style="' . $bdr_lft . $txt_left . '"><b>PTJ: </b></th>
            <th width="30%" style="' . $bdr_rgt . $txt_left . '">' . $PTJ['oun_desc'] . '</th>
            <th width="20%" style="' . $txt_left . '"><b>No POR: </b></th>
            <th width="30%" style="' . $bdr_rgt . $txt_left . '">' . $rsHeader[0]['NOPOR'] . '</th>
        </tr>
    </thead>
    <thead>
        <tr>
            <th width="20%" style="' . $bdr_lft . $txt_left . '"><b>No Invois: </b></th>
            <th width="30%" style="' . $bdr_rgt . $txt_left .'">' . $rsHeader[0]['NOINVOIS'] . '</th>
            <th width="20%" style="' . $txt_left . '"><b>No Agreement: </b></th>
            <th width="30%" style="' . $bdr_rgt . $txt_left . '">' . $rsHeader[0]['NOAGG'] . '</th>
        </tr>
        <tr>
            <th width="20%" style="' . $bdr_lft . $txt_left . '"><b>Tarikh Invois: </b></th>
            <th width="30%" style="' . $bdr_rgt . $txt_left .'">' . $rsHeader[0]['TARIKHINVOIS'] . '</th>
            <th width="20%" style="' . $txt_left . '"><b>GRN/WPN: </b></th>
            <th width="30%" style="' . $bdr_rgt . $txt_left . '">' . $rsHeader[0]['GRNWPN'] . '</th>
        </tr>
        <tr>
            <th width="20%" style="' . $bdr_lft . $bdr_top . $txt_left . '"><b>Maklumat Faktoring:</b></th>
            <th width="30%" style="' . $bdr_top . $bdr_rgt . $txt_cntr .'"></th>
            <th width="20%" style="' . $txt_left . '"><b>'.$fieldAppend1.'</b></th>
            <th width="30%" style="' . $bdr_rgt . $txt_left . '">'.$dataAppend.'</th>
        </tr>
        <tr>
            <th width="20%" style="' . $bdr_lft . $txt_left . '">Nama: </th>
            <th width="30%" style="' . $bdr_rgt . $txt_left .'">' . $factoring['FACTORINGNAME'] . '</th>
            <th width="20%" style="' . $txt_left . '"><b>'.$fieldAppend2.'</b></th>
            <th width="30%" style="' . $bdr_rgt . $txt_left . '">'.$dataAppend2.'</th>
        </tr>
		<tr>
            <th width="20%" style="' . $bdr_lft . $txt_left . '">Bank: </th>
            <th width="30%" style="' . $bdr_rgt . $txt_left .'">' . $factoring['MAKLUMATBANK'] . '</th>
            <th width="20%" style="' . $txt_left . '"><b></b></th>
            <th width="30%" style="' . $bdr_rgt . $txt_cntr . '"></th>
        </tr>
		<tr>
            <th width="20%" style="' . $bdr_lft . $txt_left . $bdr_btm . '">Akaun Bank: </th>
            <th width="30%" style="' . $bdr_rgt . $txt_left . $bdr_btm .'">' . $factoring['MAKLUMATAKAUN'] . '</th>
            <th width="20%" style="' . $txt_left . $bdr_btm . '"><b></b></th>
            <th width="30%" style="' . $bdr_rgt . $txt_cntr . $bdr_btm . '"></th>
        </tr>
        <!-- <tr>
            <th width="20%" style="' . $bdr_lft . $txt_left . $bdr_btm .'"><b></b></th>
            <th width="30%" style="' . $bdr_rgt . $txt_cntr . $bdr_btm .'"></th>
            <th width="20%" style="' . $txt_left . $bdr_btm .'"><b></b></th>
            <th width="30%" style="' . $bdr_rgt . $txt_cntr . $bdr_btm .'"> </th>
        </tr>-->
    </thead>
    <thead>
        <tr>
            <th width="100%" style="' . $bdr_lft . $txt_left . $bdr_rgt . $bdr_btm . '"><b>Perihal Bayaran : </b><br>' . $rsHeader[0]['BUTIRANITEM'] . '</th>
           <!-- <th width="50%" style="' . $txt_left . $bdr_rgt . $bdr_btm .'"><b>Alamat: </b>' . $rsHeader[0]['PAYTOADDRESS'] . '<br><br><b>Bank: </b> ' . $namabank. '
            <br><b>No Akaun Bank: </b> ' . $noakaun . '</th>-->
        </tr>
    </thead>
</table>
';

$pdf->writeHTML($txt, false, false, true, false, '');

$y1 = $pdf->GetY();

$txt ='
<table border="0" cellspacing="0" cellpadding="4" >
    <thead>
		 <tr>
            <th width="100%" style="' . $bdr_lft . $txt_left . $bdr_rgt . $bdr_btm .'"><b>Debit</b></th>
         
        </tr>
        <tr>
			<th width="15%" rowspan="2" style="' . $bdr_lft . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>Projek Kod</b></th>
            <th width="20%" rowspan="2" style="' . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>Bayar Kepada</b></th>
            <th width="22.5%" style="' . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>Maklumat Bank</b></th>
            <th width="7.5%" rowspan="2" style="' . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>Kod Akaun</b></th>
            <th width="25%" rowspan="2" style="' . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>Perkara</b></th>
            <th width="10%" rowspan="2" style="' . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>Jumlah</b></th>
        </tr>
		<tr>
			<th width="10%" style="' . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>Bank</b></th>
            <th width="12.5%" style="' . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>Akaun No</b></th>
        </tr>
    </thead>
</table>
';

$pdf->writeHTML($txt, false, false, true, false, '');

$txt ='';

foreach ($sqlDT as $dt) {
    $totalAmtDT += $dt['AMAUN'];

    $txt .= '
    <table border="0" cellspacing="0" cellpadding="2" >
        <tbody>
            <tr nobr="true">
				<th width="15%" style="' . $bdr_lft . $bdr_rgt . $txt_cntr . '">' . $dt['PROJECTCODE'] . '</th>
				<th width="20%" style="' . $bdr_rgt . $txt_cntr . '">' . $dt['PAYTO'] . '</th>
				<th width="10%" style="' . $bdr_rgt . $txt_cntr . '">' . $dt['NAMABANK'] . '</th>
				<th width="12.5%" style="' . $bdr_rgt . $txt_cntr . '">' . $dt['NOAKAUNBANK'] . '</th>
				<th width="7.5%" style="' . $bdr_rgt . $txt_cntr . '">' . $dt['KODAKAUN'] . '</th>
				<th width="25%" style="' . $bdr_rgt . $txt_left . '">' . $dt['PERIHAL'] . '</th>
				<th width="10%" style="' . $bdr_rgt . $txt_right . '">' . number_format($dt['AMAUN'], 2) . '</th>
            </tr>
        </tbody>
	</table>
';
    // echo '<pre>'; print_r($uniqueBUTIRANS);die();
}

$pdf->writeHTML($txt, false, false, true, false, '');

$y2 = $pdf->GetY();

if(($y2+$y2-$y1)>200){
    $txt ='
    <table border="0" cellspacing="0" cellpadding="4" >
        <thead>
            <tr>
                <th width="100%" style="' . $bdr_top .'"></th>
            
            </tr>
        </thead>
    </table>
    ';
    $pdf->writeHTML($txt, false, false, true, false, '');

    $pdf->AddPage('P', 'A4');
}else{
    // $txt ='
    // <table border="0" cellspacing="0" cellpadding="4" >
    //     <thead>
    //         <tr>
    //             <th width="100%" style="' . $bdr_top . $bdr_lft . $txt_left . $bdr_rgt .'"></th>
            
    //         </tr>
    //     </thead>
    // </table>
    // ';
    // $pdf->writeHTML($txt, false, false, true, false, '');
}

// var_dump($y1);
// var_dump($y2); die;

// $txt ='
// <table border="0" cellspacing="0" cellpadding="4" >
//     <thead>
       
// 		 <tr>
//             <th width="100%" style="' . $bdr_top . $bdr_lft . $txt_left . $bdr_rgt . $bdr_btm .'"></th>
         
//         </tr>
// 		 <tr>
//             <th width="100%" style="' . $bdr_lft . $txt_left . $bdr_rgt . $bdr_btm .'"><b>Kredit</b></th>
         
//         </tr>
//         <tr>
// 			<th width="15%" rowspan="2" style="' . $bdr_lft . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>Projek Kod</b></th>
//             <th width="20%" rowspan="2" style="' . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>Bayar Kepada</b></th>
//             <th width="20%" style="' . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>Maklumat Bank</b></th>
//             <th width="10%" rowspan="2" style="' . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>Kod Akaun</b></th>
//             <th width="25%" rowspan="2" style="' . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>Perkara</b></th>
//             <th width="10%" rowspan="2" style="' . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>Jumlah</b></th>
//         </tr>
// 		<tr>
// 			<th width="10%" style="' . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>Bank</b></th>
//             <th width="10%" style="' . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>Akaun No</b></th>
//         </tr>
//     </thead>
// </table>
// ';

$txt ='
<table border="0" cellspacing="0" cellpadding="4" >
    <thead>
		 <tr>
            <th width="100%" style="'. $bdr_top . $bdr_lft . $txt_left . $bdr_rgt . $bdr_btm .'"><b>Kredit</b></th>
         
        </tr>
        <tr>
			<th width="15%" rowspan="2" style="' . $bdr_lft . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>Projek Kod</b></th>
            <th width="20%" rowspan="2" style="' . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>Bayar Kepada</b></th>
            <th width="22.5%" style="' . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>Maklumat Bank</b></th>
            <th width="7.5%" rowspan="2" style="' . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>Kod Akaun</b></th>
            <th width="25%" rowspan="2" style="' . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>Perkara</b></th>
            <th width="10%" rowspan="2" style="' . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>Jumlah</b></th>
        </tr>
		<tr>
			<th width="10%" style="' . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>Bank</b></th>
            <th width="12.5%" style="' . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>Akaun No</b></th>
        </tr>
    </thead>
</table>
';
foreach ($sqlCR as $cr) {
    $totalAmtCR += $cr['AMAUN'];

    $txt .= '
    <table border="0" cellspacing="0" cellpadding="2" >
        <tbody>
            <tr nobr="true">
				<th width="15%" style="' . $bdr_lft . $bdr_rgt . $txt_cntr . '">' . $cr['PROJECTCODE'] . '</th>
				<th width="20%" style="' . $bdr_rgt . $txt_cntr . '">' . $cr['PAYTO'] . '</th>
				<th width="10%" style="' . $bdr_rgt . $txt_cntr . '">' . $cr['NAMABANK'] . '</th>
				<th width="12.5%" style="' . $bdr_rgt . $txt_cntr . '">' . $cr['NOAKAUNBANK'] . '</th>
				<th width="7.5%" style="' . $bdr_rgt . $txt_cntr . '">' . $cr['KODAKAUN'] . '</th>
				<th width="25%" style="' . $bdr_rgt . $txt_left . '">' . $cr['PERIHAL'] . '</th>
				<th width="10%" style="' . $bdr_rgt . $txt_right . '">' . number_format($cr['AMAUN'], 2) . '</th>
            </tr>
        </tbody>
	</table>
';
    // echo '<pre>'; print_r($uniqueBUTIRANS);die();
}

$txt .= '
    <table border="0" cellspacing="0" cellpadding="4" >
        <thead>
			<!--<tr>
				<th width="100%" style="' . $bdr_top . $bdr_lft . $txt_left . $bdr_rgt . $bdr_btm .'"></th>
			</tr>-->
            <tr >
				<th width="15%" style="' . $bdr_top . $bdr_lft . $txt_right . '"></th>
				<th width="15%" style="' . $bdr_top . $txt_right . '"><b>Total Debit:</b></th>
				<th width="20%" style="' . $bdr_top . $txt_left . '"><b>RM ' .  number_format($totalAmtDT, 2) . '</b></th>
				<th width="10%" style="' . $bdr_top . $txt_cntr . '"></th>
				<th width="15%" style="' . $bdr_top . $txt_right . '"><b>Total Kredit:</b></th>
				<th width="20%" style="' . $bdr_top . $txt_left . '"><b>RM ' . number_format($totalAmtCR, 2)  . '</b></th>
				<th width="5%" style="' . $bdr_top . $bdr_rgt . $txt_right . '"></th>
            </tr>
			 <tr>
				<th width="100%" style="' . $bdr_lft . $txt_left . $bdr_rgt .'"><b>Catatan:</b></th>
			</tr>
			<tr>
				<th width="100%" style="' . $bdr_lft . $txt_left . $bdr_rgt . $bdr_btm .'"></th>
			</tr>
        </thead>
	</table>
';
$pdf->writeHTML($txt, true, false, true, false, '');

if(PROJECT_TYPE=='tourism') {
	$pdf->SetY(220);
	$pdf->writeHTML('
		<table border="1" cellspacing="0" cellpadding="4" >
			<tbody>
				<tr nobr="true">
					<th width="5%" style="' . $bdr_lft . $bdr_btm . $txt_cntr . $bdr_top . '"><b>BIL.</b></th>
					<th width="95%" style="' . $bdr_lft . $bdr_rgt . $bdr_btm . $txt_cntr . $bdr_top . '"><b>TINDAKAN</b></th>
				</tr>
				<tr nobr="true">
					<th width="5%" style="' . $bdr_lft . $txt_cntr . $bdr_top .  '">1.</th>
					<th width="45%" style="' . $bdr_lft . $bdr_rgt . $txt_left . $bdr_top .  '">Disediakan Oleh: <b>' . strtoupper($workflow[0]['createdby_name']) . '</b><br>Jawatan : ' . strtoupper($workflow[0]['ssc_service_desc']) . '<br><i><span style="font-size:24px">Tarikh: ' . $workflow[0]['createddate'] . '<br>Masa: ' . $workflow[0]['createdtime'] . '<br><!--Catatan: ' . $workflow[0]['was_notes'] . '--></span></i></th>
					<th width="5%" style="' . $bdr_rgt . $txt_cntr . $bdr_top .  '">3.</th>
					<th width="45%" style="' . $bdr_rgt . $bdr_top .  '">Disemak Oleh: <b>' . strtoupper($workflow[4]['createdby_name']) . '</b><br>Jawatan : ' . strtoupper($workflow[4]['ssc_service_desc']) . '<br><i><span style="font-size:24px">Tarikh: ' . $workflow[4]['createddate'] . '<br>Masa: ' . $workflow[4]['createdtime'] . '<br><!--Catatan: ' . $workflow[4]['was_notes'] . '--></span></i></th>
				</tr>
				<tr nobr="true">
					<th width="5%" style="' . $bdr_lft . $txt_cntr . $bdr_btm .'">2.</th>
					<th width="45%" style="' . $bdr_lft . $bdr_rgt . $txt_left . $bdr_btm . '">Diperaku Oleh: <b>' . strtoupper($workflow[2]['createdby_name']) . '</b><br>Jawatan : ' . strtoupper($workflow[2]['ssc_service_desc']) . '<br><i><span style="font-size:24px">Tarikh: ' . $workflow[2]['createddate'] . '<br>Masa: ' . $workflow[2]['createdtime'] . '<br><!--Catatan: ' . $workflow[2]['was_notes'] . '--></span></i></th>
					<th width="5%" style="' . $bdr_rgt . $bdr_btm . $txt_cntr . '">4.</th>
					<th width="45%" style="' . $bdr_rgt . $bdr_btm . '">Diluluskan Oleh: <b>' . strtoupper($workflow[5]['createdby_name']) . '</b><br>Jawatan : ' . strtoupper($workflow[5]['ssc_service_desc']) . '<br><i><span style="font-size:24px">Tarikh: ' . $workflow[5]['createddate'] . '<br>Masa: ' . $workflow[5]['createdtime'] . '<br><!--Catatan: ' . $workflow[5]['was_notes'] . '--></span></i></th>
				</tr>
			</tbody>
		</table>
	', true, false, true, false, '');
}
else {
	// $pdf->AddPage('P', 'A4');
	$signature_new_page = 1;

	$label = [
		"ENTRY" => "Disediakan Oleh",
		"CHECK" => "Disemak Oleh",
		"ENDORSE" => "Diluluskan Oleh",
		"ENDORSED" => "Diluluskan Oleh",
		"RECEIVE" => "Diterima Oleh",
		"VERIFIED" => "Disahkan Oleh",
		"VERIFY" => "Disahkan Oleh",
		"APPROVED" => "Diluluskan Oleh",
		"APPROVE" => "Diluluskan Oleh",
	];

	// echo json_encode($workflow); die;
	for($row=0; $row<count($workflow); $row++) {
		$file = '../../../../upload/signature/'.$workflow[$row]['stf_staff_id'].'.png';
		if(file_exists($file)) {
			$resize = getimagesize($file)[0]>getimagesize($file)[1]?'width="40"':'height="20"';
			$file = '<img src="'.$file.'" '.$resize.'><br>';
		}
		else $file = '<p></p>';

		$rowtr .= '
			<tr>
				<th style="' . $bdr_lft . '">     '.$label[$workflow[$row]['was_status']].' : <br>     ' . $workflow[$row]['createddate'] . ' ' . $workflow[$row]['createdtime'] . '</th>
				<th style="' . $bdr_lft . '">     '.strtoupper($workflow[$row]['createdby_name']) . '<br>     ' . $workflow[$row]['ssc_service_desc'] . '</th>
				<th style="' . $bdr_rgt . '">     '.$file.'</th>
			</tr>
		';
	}

	$pdf->writeHTML('
		<table border="0.5" cellspacing="0" cellpadding="5" class="">
			<tr>
				<th width="50%" style="' . $bdr_lft . $bdr_rgt . $bdr_top . $bdr_btm . $txt_cntr . '">Tarikh</th>
				<th width="50%" style="' . $bdr_lft . $bdr_rgt . $bdr_top . $bdr_btm . $txt_cntr . '">Nama Pegawai</th>
			</tr>
		</table>
		<table border="0.5" cellspacing="0" cellpadding="0" class="">
			<tr>
				<th width="50%" style="' . $bdr_lft . '"></th>
				<th width="40%" style="' . $bdr_lft . '"></th>
				<th width="10%" style="' . $bdr_rgt . '"></th>
			</tr>
			'.$rowtr.'
		</table>
		<p></p><p></p><p></p><p></p>
	', true, false, true, false, '');
}

// SENARAI SEMAK UNTUK ARAHAN PEMBAYARAN

if(	count($senarai_semak) > 0){
	if(!$signature_new_page) $pdf->AddPage('P', 'A4');
	$pdf->setPrintFooter(false);
	$txt = '
		<!--<br pagebreak="true"/> -->
		<table border="0" cellspacing="0" cellpadding="1" >
			<thead>
				<tr id="">
					<th width="100%"  style="' . $txt_cntr . '"><u><b>SENARAI SEMAK UNTUK ARAHAN PEMBAYARAN</b></u></th>
				</tr>
			</thead>
		</table>
		<p></p>
		<table border="0" cellspacing="0" cellpadding="4" >
			<thead>
				<tr>
					<th width="12%" style="' . $bdr_top . $bdr_lft . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>KOD AKAUN</b></th>
					<th width="25%" style="' . $bdr_top . $bdr_lft . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>KETERANGAN AKAUN</b></th>
					<th width="45%" style="' . $bdr_top . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>PERKARA</b></th>
					<th width="06%" style="' . $bdr_top . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>ADA</b></th>
					<th width="06%" style="' . $bdr_top . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>TIADA</b></th>
					<th width="06%" style="' . $bdr_top . $bdr_rgt . $bdr_btm . $txt_cntr . '"><b>TB</b></th>
				</tr>
			</thead>
		</table>
	';

	foreach ($senarai_semak as $ss) {

		$txt .= '
		<table border="0" cellspacing="0" cellpadding="3" >
			<tbody>
				<tr nobr="true">
					<th width="12%" style="' .  $bdr_lft . $bdr_rgt . $txt_cntr . '">' . $ss['KODAKAUN'] . '</th>
					<th width="25%" style="' .  $bdr_lft . $bdr_rgt . $txt_left . '">' . $ss['KETERANGANAKAUN'] . '</th>
					<th width="45%" style="' .  $bdr_rgt . $txt_left . '"><u><b>' . $ss['PERKARA'] . '</b></u></th>
					<th width="06%" style="' .  $bdr_rgt . $txt_cntr . '"></th>
					<th width="06%" style="' .  $bdr_rgt . $txt_cntr . '"></th>
					<th width="06%" style="' .  $bdr_rgt . $txt_cntr . '"></th>
				</tr>	
		';
						
				$checklist = executeQueryV2("SELECT
													cad_sequence_no SEQ,
													CAD.cad_checklist CHECKLIST
												FROM " . DB2 . ".checklist_ap_details CAD,
												" . DB2 . ".checklist_ap_master CAM
												WHERE CAM.cam_checklist_id = CAD.cam_checklist_id
												AND CAM.cam_checklist_id = ?
												ORDER BY cad_sequence_no ASC"
												, [$ss['cam_checklist_id']]);
				
				foreach ($checklist as $cc) {
					
					$txt .= '
					<tr nobr="true">
						<th width="12%" style="' . $bdr_lft . $bdr_rgt . '"></th>
						<th width="25%" style="' . $bdr_rgt . '"></th>
						<th width="03%" style="' . $txt_left . '">'. numberToRoman($cc['SEQ']) .'</th>
						<th width="42%" style="' . $bdr_rgt . $txt_left . '"> ' . $cc['CHECKLIST'] . '</th>
						<th width="06%" style="' . $bdr_rgt . $txt_cntr . '"><img src='.$check.'></th>
						<th width="06%" style="' . $bdr_rgt . $txt_cntr . '"><img src='.$check.'></th>
						<th width="06%" style="' . $bdr_rgt . $txt_cntr . '"><img src='.$check.'></th>
					</tr>
					';
				}
				$txt .= '			
			</tbody>
		</table>
	';
	}
	$txt .= '<table><tr nobr="true"><th width="100%" style="' . $bdr_top . '"></th></tr></table>	';
	$pdf->writeHTML($txt, true, false, true, false, '');
	
}


// $txt .= '
//     <table border="0" cellspacing="0" cellpadding="4" >
//         <tbody>
//             <tr nobr="true">
//                 <th width="5%" style="' . $bdr_lft . $bdr_btm . $txt_cntr . $bdr_top . '"><b>BIL.</b></th>
// 				<th width="95%" style="' . $bdr_lft . $bdr_rgt . $bdr_btm . $txt_cntr . $bdr_top . '"><b>TINDAKAN</b></th>
// 				<!--<th width="50%" style="' . $bdr_btm . $txt_cntr . $bdr_rgt . $bdr_top . '"><b>Jabatan Bendahari</b></th>-->
//             </tr>
//             <tr nobr="true">
//                 <th width="5%" style="' . $bdr_lft . $txt_cntr . $bdr_top .  '">1.</th>
//                 <th width="45%" style="' . $bdr_lft . $bdr_rgt . $txt_left . $bdr_top .  '">Di Sediakan Oleh: <b>' . strtoupper($workflow[0]['createdby_name']) . '</b><br>Jawatan : ' . strtoupper($workflow[0]['ssc_service_desc']) . '<br><i><span style="font-size:24px">Tarikh: ' . $workflow[0]['createddate'] . '<br>Masa: ' . $workflow[0]['createdtime'] . '<br><!--Catatan: ' . $workflow[0]['was_notes'] . '--></span></i></th>
// 				<th width="5%" style="' . $bdr_rgt . $txt_cntr . $bdr_top .  '">3.</th>
// 				<th width="45%" style="' . $bdr_rgt . $bdr_top .  '">Di Semak Oleh: <b>' . strtoupper($workflow[4]['createdby_name']) . '</b><br>Jawatan : ' . strtoupper($workflow[4]['ssc_service_desc']) . '<br><i><span style="font-size:24px">Tarikh: ' . $workflow[4]['createddate'] . '<br>Masa: ' . $workflow[4]['createdtime'] . '<br><!--Catatan: ' . $workflow[4]['was_notes'] . '--></span></i></th>
//             </tr>
//             <tr nobr="true">
//                 <th width="5%" style="' . $bdr_lft . $txt_cntr . $bdr_btm .'">2.</th>
// 				 <th width="45%" style="' . $bdr_lft . $bdr_rgt . $txt_left . $bdr_btm . '">Di Peraku Oleh: <b>' . strtoupper($workflow[2]['createdby_name']) . '</b><br>Jawatan : ' . strtoupper($workflow[2]['ssc_service_desc']) . '<br><i><span style="font-size:24px">Tarikh: ' . $workflow[2]['createddate'] . '<br>Masa: ' . $workflow[2]['createdtime'] . '<br><!--Catatan: ' . $workflow[2]['was_notes'] . '--></span></i></th>
// 				 <th width="5%" style="' . $bdr_rgt . $bdr_btm . $txt_cntr . '">4.</th>
// 				<th width="45%" style="' . $bdr_rgt . $bdr_btm . '">Diluluskan Oleh: <b>' . strtoupper($workflow[5]['createdby_name']) . '</b><br>Jawatan : ' . strtoupper($workflow[5]['ssc_service_desc']) . '<br><i><span style="font-size:24px">Tarikh: ' . $workflow[5]['createddate'] . '<br>Masa: ' . $workflow[5]['createdtime'] . '<br><!--Catatan: ' . $workflow[5]['was_notes'] . '--></span></i></th>
// 			</tr>
//             <!--<tr>
// 				<th width="100%" style="' . $bdr_lft . $bdr_rgt . $txt_left . $bdr_btm .'"><b>Peringatan Penting :</b>
//                     <ol>
//                         <li>Bil/Invois telah disahkan</li>
//                         <li>Cop tarikh penerimaan invois telah diturunkan</li>
//                         <li>Perakuan pembekal di PO telah dicop dan ditandatangani</li>
//                         <li>Nama dan alamat di bil/invois sama dengan PO</li>
//                         <li>Terimaan barang telah dilakukan bagi bekalan/perkhidmatan menggunakan PO.</li>
//                         <li>Ruang Perihal Bayaran/Penjelasan juga perlu diisi jika terdapat perbezaan harga diantara bil dan PO</li>
//                         <li>Sila sediakan laporan berasingan bagi bayaran berkelompok.</li>
//                     </ol>
//                 </th>
// 			</tr>-->
// 		</tbody>
//     </table>
//     <!-- <br pagebreak="true"/> -->
// ';


// $pdf->Output('Daftar Akaun Pemiutang (PDF).pdf', 'I');

// FIX: Manual Header Generation
$filename = 'Daftar_Akaun_Pemiutang_PDF.pdf';

// Clean buffer to prevent corruption
if (ob_get_length()) ob_clean();

// Set headers manually (NO semicolon at the end of Content-Disposition)
header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="' . $filename . '"');
header('Cache-Control: private, max-age=0, must-revalidate');
header('Pragma: public');

// Output PDF as string
echo $pdf->Output($filename, 'S');
exit;
