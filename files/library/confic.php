<?php
class Privileges_Heading_DB
{
	public $mainheading=array();
	public $subheading=array();
	
	function __construct()
{
	$this->mainheading = array(								//DB versus Menu
				"Clients"=> 'clients'
				);
				
	$this->subheading = array(								//DB versus Menu
				"Add Clients" => 'add clients',
				"View Clients"=> 'view clients',
				"Edit Clients" => 'edit clients',
				"Deactivate Clients" => 'deactivate clients' 
				);
				
}

}

?>