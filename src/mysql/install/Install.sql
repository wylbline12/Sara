--
-- Table structure for table `version_ver`
--

CREATE TABLE `version_ver` (
  `ver_ID` mediumint(9) unsigned NOT NULL auto_increment,
  `ver_version` varchar(50) NOT NULL default '',
  `ver_update_start` datetime default NULL,
  `ver_update_end` datetime default NULL,
  PRIMARY KEY  (`ver_ID`),
  UNIQUE KEY `ver_version` (`ver_version`)
) ENGINE=InnoDB CHARACTER SET utf8 COLLATE utf8_unicode_ci  AUTO_INCREMENT=1 ;

-- --------------------------------------------------------

--
-- Table structure for table `config_cfg`
--

CREATE TABLE `config_cfg` (
  `cfg_name` varchar(50) NOT NULL default '',
  `cfg_value` text,
  PRIMARY KEY (`cfg_name`)
) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- `src/mysql/upgrade/6.2.0.sql` to delete the deprecated config row.

--
-- Table structure for table `deposit_dep`
--

CREATE TABLE `deposit_dep` (
  `dep_ID` mediumint(9) unsigned NOT NULL auto_increment,
  `dep_Date` date default NULL,
  `dep_Comment` text,
  `dep_EnteredBy` mediumint(9) unsigned default NULL,
  `dep_Closed` tinyint(1) NOT NULL default '0',
  `dep_Type` enum('Bank','CreditCard','BankDraft') NOT NULL default 'Bank',
  PRIMARY KEY  (`dep_ID`)
) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci PACK_KEYS=0 AUTO_INCREMENT=1 ;

--
-- Dumping data for table `deposit_dep`
--

-- --------------------------------------------------------

--
-- Table structure for table `donationfund_fun`
--

CREATE TABLE `donationfund_fun` (
  `fun_ID` tinyint(3) NOT NULL auto_increment,
  `fun_Active` enum('true','false') NOT NULL default 'true',
  `fun_Name` varchar(30) default NULL,
  `fun_Description` varchar(100) default NULL,
  `fun_Order` int(11) NOT NULL DEFAULT 0,
  `fun_Category` varchar(50) default NULL,
  `import_batch_id` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY  (`fun_ID`),
  UNIQUE KEY `fun_Name_unique` (`fun_Name`),
  KEY `donationfund_fun_import_batch_idx` (`import_batch_id`)
) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci  AUTO_INCREMENT=2 ;

--
-- Dumping data for table `donationfund_fun`
--

INSERT INTO `donationfund_fun` (`fun_ID`, `fun_Active`, `fun_Name`, `fun_Description`, `fun_Order`) VALUES
  (1, 'true', 'General Fund', 'General income for the operating budget', 1);

-- --------------------------------------------------------

--
-- Table structure for table `eventcountnames_evctnm`
--

CREATE TABLE `eventcountnames_evctnm` (
  `evctnm_countid` int(5) NOT NULL auto_increment,
  `evctnm_eventtypeid` smallint(5) NOT NULL default '0',
  `evctnm_countname` varchar(20) NOT NULL default '',
  UNIQUE KEY `evctnm_countid` (`evctnm_countid`),
  UNIQUE KEY `evctnm_eventtypeid` (`evctnm_eventtypeid`,`evctnm_countname`)
) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci  AUTO_INCREMENT=7 ;

--
-- Dumping data for table `eventcountnames_evctnm`
--

INSERT INTO `eventcountnames_evctnm` (`evctnm_countid`, `evctnm_eventtypeid`, `evctnm_countname`) VALUES
  (1, 1, 'Members'),
  (2, 1, 'Visitors'),
  (3, 2, 'Members'),
  (4, 2, 'Visitors');

-- --------------------------------------------------------

--
-- Table structure for table `eventcounts_evtcnt`
--

CREATE TABLE `eventcounts_evtcnt` (
  `evtcnt_eventid` int(5) NOT NULL default '0',
  `evtcnt_countid` int(5) NOT NULL default '0',
  `evtcnt_countname` varchar(20) default NULL,
  `evtcnt_countcount` int(6) default NULL,
  `evtcnt_notes` varchar(20) default NULL,
  PRIMARY KEY  (`evtcnt_eventid`,`evtcnt_countid`)
) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

--
-- Dumping data for table `eventcounts_evtcnt`
--

-- --------------------------------------------------------

--
-- Table structure for table `events_event`
--

CREATE TABLE `events_event` (
  `event_id` int(11) NOT NULL auto_increment,
  `event_type` int(11) NOT NULL default '0',
  `event_title` varchar(255) NOT NULL default '',
  `event_desc` varchar(255) default NULL,
  `event_text` text,
  `event_start` datetime NOT NULL,
  `event_end` datetime NOT NULL,
  `inactive` int(1) NOT NULL default '0',
  `location_id` INT DEFAULT NULL,
  `event_room` varchar(100) DEFAULT NULL,
  `primary_contact_person_id` INT DEFAULT NULL,
  `secondary_contact_person_id` INT DEFAULT NULL,
  -- Volunteer v2 (#9713, D9): optional owning volunteer ministry. The FOREIGN KEY is added
  -- further down, after volunteer_ministry_vmin is created — this table is declared long
  -- before it and MySQL will not accept a forward reference.
  `event_ministry_id` int(11) DEFAULT NULL,
  `event_url` text,
  PRIMARY KEY  (`event_id`),
  KEY `event_ministry_idx` (`event_ministry_id`)
) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci AUTO_INCREMENT=1;

--
-- Dumping data for table `events_event`
--

-- --------------------------------------------------------

--
-- Table structure for table `event_audience`
--

CREATE TABLE `event_audience` (
  `event_id` INT NOT NULL,
  `group_id` INT NOT NULL,
  PRIMARY KEY (`event_id`,`group_id`)
) ENGINE=InnoDB CHARACTER SET utf8 COLLATE utf8_unicode_ci;

--
-- Table structure for table `event_attend`
--

CREATE TABLE `event_attend` (
  `attend_id` int(11) NOT NULL auto_increment,
  `event_id` int(11) NOT NULL default '0',
  `person_id` int(11) NOT NULL default '0',
  `checkin_date` datetime default NULL,
  `checkin_id` int(11) default NULL,
  `checkout_date` datetime default NULL,
  `checkout_id` int(11) default NULL,
  `import_batch_id` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY  (`attend_id`),
  UNIQUE KEY `event_id` (`event_id`,`person_id`),
  KEY `event_attend_import_batch_idx` (`import_batch_id`)
) ENGINE=InnoDB CHARACTER SET utf8 COLLATE utf8_unicode_ci;

--
-- Dumping data for table `event_attend`
--

-- --------------------------------------------------------

--
-- Table structure for table `event_types`
--

CREATE TABLE `event_types` (
  `type_id` int(11) NOT NULL auto_increment,
  `type_name` varchar(255) NOT NULL default '',
  `type_defstarttime` time NOT NULL default '00:00:00',
  `type_defrecurtype` enum('none','weekly','monthly','yearly') NOT NULL default 'none',
  `type_defrecurDOW` enum('Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday') NOT NULL default 'Sunday',
  `type_defrecurDOM` char(2) NOT NULL default '0',
  `type_defrecurDOY` date NOT NULL default '2000-01-01',
  `type_active` int(1) NOT NULL default '1',
  `type_grpid` mediumint(9),

  PRIMARY KEY  (`type_id`)
) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci  AUTO_INCREMENT=3 ;

--
-- Dumping data for table `event_types`
--

INSERT INTO `event_types` (`type_id`, `type_name`, `type_defstarttime`, `type_defrecurtype`, `type_defrecurDOW`, `type_defrecurDOM`, `type_defrecurDOY`, `type_active`) VALUES
  (1, 'Church Service', '10:30:00', 'weekly', 'Sunday', '', '2016-01-01', 1),
  (2, 'Sunday School', '09:30:00', 'weekly', 'Sunday', '', '2016-01-01', 1),
  (3, 'Other', '00:00:00', 'none', 'Sunday', '', '2016-01-01', 1);

-- --------------------------------------------------------

CREATE TABLE `calendars` (
  `calendar_id` INT NOT NULL auto_increment,
  `name` VARCHAR(128) NOT NULL,
  `accesstoken` VARCHAR(255),
  `foregroundColor` VARCHAR(6),
  `backgroundColor` VARCHAR(6),
  -- The volunteer ministry this calendar belongs to, NULL for a church-wide
  -- calendar. The foreign key to `volunteer_ministry_vmin` is added by the
  -- Volunteer v2 schema, which creates that table (see
  -- mysql/upgrade/7.8.0-member-portal-calendars.sql).
  `ministry_id` INT NULL DEFAULT NULL,
  PRIMARY KEY (`calendar_id`),
  UNIQUE KEY `accesstoken` (`accesstoken`),
  KEY `calendars_ministry_idx` (`ministry_id`)
) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

INSERT INTO `calendars` (`calendar_id`,`name`,`accesstoken`,`foregroundColor`,`backgroundColor`) VALUES
 (1,"Public Calendar",NULL,"FFFFFF","00AA00"),
 (2,"Private Calendar",NULL,"FFFFFF","0000AA");

-- A new install shows "Public Calendar" in the Member Portal; every other
-- calendar, and every system calendar, starts switched off (Member Portal,
-- #9866). An *upgrade* writes no row here, so an existing church falls back to
-- the code default of `aPortalCalendars` — an empty list, i.e. nothing is
-- shared with members until an administrator says so.
INSERT INTO `config_cfg` (`cfg_name`,`cfg_value`) VALUES
 ('aPortalCalendars','[{"type":"calendar","id":1}]'),
 ('iDoNotEmailPropertyId','4');

# This is a join-table to link an event with a calendar
CREATE TABLE `calendar_events` (
  `calendar_id` INT NOT NULL,
  `event_id` INT NOT NULL,
  PRIMARY KEY (`calendar_id`,`event_id`)
) ENGINE=InnoDB CHARACTER SET utf8 COLLATE utf8_unicode_ci;

--
-- Table structure for table `family_custom`
--

CREATE TABLE `family_custom` (
  `fam_ID` mediumint(9) NOT NULL default '0',
  PRIMARY KEY  (`fam_ID`)
) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

--
-- Dumping data for table `family_custom`
--

-- --------------------------------------------------------

--
-- Table structure for table `family_custom_master`
--

CREATE TABLE `family_custom_master` (
  `fam_custom_Order` smallint(6) NOT NULL default '0',
  `fam_custom_Field` varchar(5) NOT NULL default '',
  `fam_custom_Name` varchar(40) NOT NULL default '',
  `fam_custom_Special` mediumint(8) unsigned default NULL,
  `fam_custom_FieldSec` tinyint(4) NOT NULL default '1',
  `type_ID` tinyint(4) NOT NULL default '0'
) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

--
-- Dumping data for table `family_custom_master`
--

-- --------------------------------------------------------

--
-- Table structure for table `family_fam`
--

CREATE TABLE `family_fam` (
  `fam_ID` mediumint(9) unsigned NOT NULL auto_increment,
  `fam_Name` varchar(50) default NULL,
  `fam_Address1` varchar(255) default NULL,
  `fam_Address2` varchar(255) default NULL,
  `fam_City` varchar(50) default NULL,
  `fam_State` varchar(50) default NULL,
  `fam_Zip` varchar(50) default NULL,
  `fam_Country` varchar(50) default NULL,
  `fam_SecondAddress1` varchar(255) default NULL,
  `fam_SecondAddress2` varchar(255) default NULL,
  `fam_SecondCity` varchar(50) default NULL,
  `fam_SecondState` varchar(50) default NULL,
  `fam_SecondZip` varchar(50) default NULL,
  `fam_SecondCountry` varchar(50) default NULL,
  `fam_SecondIsMailing` tinyint(1) unsigned NOT NULL default '0',
  `fam_HomePhone` varchar(30) default NULL,
  `fam_WeddingDate` date default NULL,
  `fam_DateEntered` datetime NOT NULL,
  `fam_DateLastEdited` datetime default NULL,
  `fam_EnteredBy` smallint(5) NOT NULL default '0',
  `fam_EditedBy` smallint(5) unsigned default '0',
  `fam_scanCheck` text,
  `fam_scanCredit` text,
  `fam_SendNewsLetter` enum('FALSE','TRUE') NOT NULL default 'FALSE',
  `fam_DateDeactivated` date default NULL,
  `fam_Latitude` double default NULL,
  `fam_Longitude` double default NULL,
  `fam_GeocodeTriedAt` timestamp NULL default NULL,
  `fam_Envelope` mediumint(9) NOT NULL default '0',
  `fam_NeedsReview` tinyint(1) unsigned NOT NULL default '0',
  `fam_ExternalID` varchar(50) default NULL,
  `fam_Guid` char(36) CHARACTER SET ascii DEFAULT NULL,
  `import_batch_id` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY  (`fam_ID`),
  UNIQUE KEY `fam_guid_uidx` (`fam_Guid`),
  INDEX `idx_fam_ExternalID` (`fam_ExternalID`),
  KEY `family_fam_import_batch_idx` (`import_batch_id`)
) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci AUTO_INCREMENT=1 ;

--
-- Dumping data for table `family_fam`
--

-- --------------------------------------------------------

--
-- Table structure for table `family_email_move_fem`
-- (member sign-in row 11: one row per family email moved to people, design 10.1)
--

CREATE TABLE `family_email_move_fem` (
  `fem_ID`           int(10) unsigned      NOT NULL AUTO_INCREMENT,
  `fem_fam_ID`       mediumint(9) unsigned NOT NULL,
  `fem_Email`        varchar(100)          NOT NULL,
  `fem_Outcome`      enum('pending','head','spouse','held','noted') NOT NULL DEFAULT 'pending',
  `fem_Reason`       enum('both_have_email','no_adult','other_person') DEFAULT NULL,
  `fem_per_ID`       mediumint(9) unsigned DEFAULT NULL,
  `fem_NeedsConfirm` tinyint(1) unsigned   NOT NULL DEFAULT 0,
  `fem_DateMoved`    datetime              NOT NULL,
  PRIMARY KEY (`fem_ID`),
  KEY `fem_fam_idx` (`fem_fam_ID`),
  KEY `fem_per_idx` (`fem_per_ID`),
  KEY `fem_outcome_idx` (`fem_Outcome`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `groupprop_master`
--

CREATE TABLE `groupprop_master` (
  `grp_ID` mediumint(9) unsigned NOT NULL default '0',
  `prop_ID` tinyint(3) unsigned NOT NULL default '0',
  `prop_Field` varchar(5) NOT NULL default '0',
  `prop_Name` varchar(40) default NULL,
  `prop_Description` varchar(60) default NULL,
  `type_ID` smallint(5) unsigned NOT NULL default '0',
  `prop_Special` mediumint(9) unsigned default NULL,
  `prop_PersonDisplay` enum('false','true') NOT NULL default 'false'
) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci COMMENT='Group-specific properties order, name, description, type';

--
-- Dumping data for table `groupprop_master`
--

-- --------------------------------------------------------

--
-- Table structure for table `group_grp`
--

CREATE TABLE `group_grp` (
  `grp_ID` mediumint(8) unsigned NOT NULL auto_increment,
  `grp_Type` tinyint(4) NOT NULL default '0',
  `grp_RoleListID` mediumint(8) unsigned NOT NULL default '0',
  `grp_DefaultRole` mediumint(9) NOT NULL default '0',
  `grp_Name` varchar(50) NOT NULL default '',
  `grp_Description` text,
  `grp_hasSpecialProps` BOOLEAN NOT NULL default 0,
  `grp_active` BOOLEAN NOT NULL default 1,
  `grp_include_email_export` BOOLEAN NOT NULL default 1,
  `grp_ministry_id` int(11) default NULL,
  `import_batch_id` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY  (`grp_ID`),
  KEY `grp_ministry_idx` (`grp_ministry_id`),
  KEY `group_grp_import_batch_idx` (`import_batch_id`)
) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci AUTO_INCREMENT=1 ;

--
-- Dumping data for table `group_grp`
--


-- --------------------------------------------------------

--
-- Table structure for table `list_lst`
--

CREATE TABLE `list_lst` (
  `lst_ID` mediumint(8) unsigned NOT NULL default '0',
  `lst_OptionID` mediumint(8) unsigned NOT NULL default '0',
  `lst_OptionSequence` tinyint(3) unsigned NOT NULL default '0',
  `lst_OptionName` varchar(50) NOT NULL default '',
  `import_batch_id` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY (`lst_ID`, `lst_OptionID`),
  KEY `list_lst_import_batch_idx` (`import_batch_id`)
) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

--
-- Dumping data for table `list_lst`
--

INSERT INTO `list_lst` (`lst_ID`, `lst_OptionID`, `lst_OptionSequence`, `lst_OptionName`) VALUES
  (1, 1, 1, 'Member'),
  (1, 2, 2, 'Regular Attender'),
  (1, 3, 3, 'Guest'),
  (1, 5, 4, 'Non-Attender'),
  (1, 4, 5, 'Non-Attender (staff)'),
  (2, 1, 1, 'Head of Household'),
  (2, 2, 2, 'Spouse'),
  (2, 3, 3, 'Child'),
  (2, 4, 4, 'Other Relative'),
  (2, 5, 5, 'Non Relative'),
  (3, 1, 1, 'Ministry'),
  (3, 2, 2, 'Team'),
  (3, 3, 3, 'Bible Study'),
  (3, 4, 4, 'Sunday School Class'),
  (4, 1, 1, 'True / False'),
  (4, 2, 2, 'Date'),
  (4, 3, 3, 'Text Field (50 char)'),
  (4, 4, 4, 'Text Field (100 char)'),
  (4, 5, 5, 'Text Field (Long)'),
  (4, 6, 6, 'Year'),
  (4, 7, 7, 'Season'),
  (4, 8, 8, 'Number'),
  (4, 9, 9, 'Person from Group'),
  (4, 10, 10, 'Money'),
  (4, 11, 11, 'Phone Number'),
  (4, 12, 12, 'Custom Drop-Down List'),
  (5, 1, 1, 'bAll'),
  (5, 2, 2, 'bAdmin'),
  (5, 3, 3, 'bAddRecords'),
  (5, 4, 4, 'bEditRecords'),
  (5, 5, 5, 'bDeleteRecords'),
  (5, 7, 7, 'bManageGroups'),
  (5, 8, 8, 'bFinance'),
  (5, 9, 9, 'bNotes'),
  (6, 4, 1, 'Pre-K'),
  (6, 5, 2, 'Kindergarten'),
  (6, 6, 3, '1st'),
  (6, 7, 4, '2nd'),
  (6, 8, 5, '3rd'),
  (6, 9, 6, '4th'),
  (6, 10, 7, '5th'),
  (6, 11, 8, '6th'),
  (6, 12, 9, '7th'),
  (6, 13, 10, '8th'),
  (6, 14, 11, '9th'),
  (6, 15, 12, '10th'),
  (6, 16, 13, '11th'),
  (6, 17, 14, '12th'),
  (10, 1, 1, 'Teacher'),
  (10, 2, 2, 'Student'),
  (11, 1, 1, 'Member'),
  (12, 1, 1, 'Teacher'),
  (12, 2, 2, 'Student');

-- --------------------------------------------------------

--
-- Table structure for table `note_nte`
--

CREATE TABLE `note_nte` (
  `nte_ID` mediumint(8) unsigned NOT NULL auto_increment,
  `nte_per_ID` mediumint(8) unsigned NOT NULL default '0',
  `nte_fam_ID` mediumint(8) unsigned NOT NULL default '0',
  `nte_Private` mediumint(8) unsigned NOT NULL default '0',
  `nte_Text` text,
  `nte_DateEntered` datetime NOT NULL,
  `nte_DateLastEdited` datetime default NULL,
  `nte_EnteredBy` mediumint(8) NOT NULL default '0',
  `nte_EditedBy` mediumint(8) unsigned NOT NULL default '0',
  `nte_Type` varchar(50) DEFAULT NULL,
  PRIMARY KEY  (`nte_ID`),
  INDEX `idx_nte_per_ID` (`nte_per_ID`),
  INDEX `idx_nte_fam_ID` (`nte_fam_ID`)
) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci AUTO_INCREMENT=1 ;

--
-- Dumping data for table `note_nte`
--

-- --------------------------------------------------------

--
-- Table structure for table `person2group2role_p2g2r`
--

CREATE TABLE `person2group2role_p2g2r` (
  `p2g2r_per_ID` mediumint(8) unsigned NOT NULL default '0',
  `p2g2r_grp_ID` mediumint(8) unsigned NOT NULL default '0',
  `p2g2r_rle_ID` mediumint(8) unsigned NOT NULL default '0',
  `import_batch_id` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY  (`p2g2r_per_ID`,`p2g2r_grp_ID`),
  KEY `p2g2r_per_ID` (`p2g2r_per_ID`,`p2g2r_grp_ID`,`p2g2r_rle_ID`),
  KEY `person2group2role_p2g2r_import_batch_idx` (`import_batch_id`)
) ENGINE=InnoDB CHARACTER SET utf8 COLLATE utf8_unicode_ci;

--
-- Dumping data for table `person2group2role_p2g2r`
--

-- --------------------------------------------------------

--
-- Table structure for table `person_custom`
--

CREATE TABLE `person_custom` (
  `per_ID` mediumint(9) NOT NULL default '0',
  PRIMARY KEY  (`per_ID`)
) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

--
-- Dumping data for table `person_custom`
--

-- --------------------------------------------------------

--
-- Table structure for table `person_custom_master`
--

CREATE TABLE `person_custom_master` (
  `custom_Order` smallint(6) NOT NULL default '0',
  `custom_Field` varchar(5) NOT NULL default '',
  `custom_Name` varchar(40) NOT NULL default '',
  `custom_Special` mediumint(8) unsigned default NULL,
  `custom_FieldSec` tinyint(4) NOT NULL,
  `type_ID` tinyint(4) NOT NULL default '0',
  PRIMARY KEY (`custom_Field`)
) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

--
-- Dumping data for table `person_custom_master`
--

-- --------------------------------------------------------

--
-- Table structure for table `person_per`
--

CREATE TABLE `person_per` (
  `per_ID` mediumint(9) unsigned NOT NULL auto_increment,
  `per_Title` varchar(50) default NULL,
  `per_FirstName` varchar(50) default NULL,
  `per_MiddleName` varchar(50) default NULL,
  `per_LastName` varchar(50) default NULL,
  `per_Suffix` varchar(50) default NULL,
  `per_Address1` varchar(50) default NULL,
  `per_Address2` varchar(50) default NULL,
  `per_City` varchar(50) default NULL,
  `per_State` varchar(50) default NULL,
  `per_Zip` varchar(50) default NULL,
  `per_Country` varchar(50) default NULL,
  `per_HomePhone` varchar(30) default NULL,
  `per_WorkPhone` varchar(30) default NULL,
  `per_CellPhone` varchar(30) default NULL,
  `per_Email` varchar(100) default NULL,
  `per_WorkEmail` varchar(50) default NULL,
  `per_BirthMonth` tinyint(3) unsigned NOT NULL default '0',
  `per_BirthDay` tinyint(3) unsigned NOT NULL default '0',
  `per_BirthYear` smallint(4) unsigned default NULL,
  `per_MembershipDate` date default NULL,
  `per_DateDeceased` date default NULL,
  `per_Gender` tinyint(1) unsigned NOT NULL default '0',
  `per_fmr_ID` tinyint(3) unsigned NOT NULL default '0',
  `per_cls_ID` tinyint(3) unsigned NOT NULL default '0',
  `per_fam_ID` smallint(5) unsigned NOT NULL default '0',
  `per_Envelope` smallint(5) unsigned default NULL,
  `per_DateLastEdited` datetime default NULL,
  `per_DateEntered` datetime NOT NULL,
  `per_EnteredBy` smallint(5)  NOT NULL default '0',
  `per_EditedBy` smallint(5) unsigned default '0',
  `per_FriendDate` date default NULL,
  `per_Flags` mediumint(9) NOT NULL default '0',
  `per_Facebook` varchar(50) default NULL,
  `per_Twitter` varchar(50) default NULL,
  `per_LinkedIn` varchar(50) default NULL,
  `per_DateDeactivated` date DEFAULT NULL,
  `per_NeedsReview` tinyint(1) unsigned NOT NULL default '0',
  `per_grd_ID` mediumint(8) unsigned default NULL,
  `per_Latitude` double default NULL,
  `per_Longitude` double default NULL,
  `per_GeocodeTriedAt` timestamp NULL default NULL,
  `per_ExternalID` varchar(50) default NULL,
  `per_Guid` char(36) CHARACTER SET ascii DEFAULT NULL,
  `import_batch_id` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY  (`per_ID`),
  UNIQUE KEY `per_guid_uidx` (`per_Guid`),
  INDEX `idx_per_fam_ID` (`per_fam_ID`),
  INDEX `idx_per_cls_ID` (`per_cls_ID`),
  INDEX `idx_per_fmr_ID` (`per_fmr_ID`),
  INDEX `idx_per_grd_ID` (`per_grd_ID`),
  INDEX `idx_per_ExternalID` (`per_ExternalID`),
  KEY `person_per_import_batch_idx` (`import_batch_id`)
) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci  AUTO_INCREMENT=2 ;

--
-- Dumping data for table `person_per`
--

INSERT INTO `person_per` (`per_ID`, `per_Title`, `per_FirstName`, `per_MiddleName`, `per_LastName`, `per_Suffix`, `per_Address1`, `per_Address2`, `per_City`, `per_State`, `per_Zip`, `per_Country`, `per_HomePhone`, `per_WorkPhone`, `per_CellPhone`, `per_Email`, `per_WorkEmail`, `per_BirthMonth`, `per_BirthDay`, `per_BirthYear`, `per_MembershipDate`, `per_Gender`, `per_fmr_ID`, `per_cls_ID`, `per_fam_ID`, `per_Envelope`, `per_DateLastEdited`, `per_DateEntered`, `per_EnteredBy`, `per_EditedBy`, `per_FriendDate`, `per_Flags`) VALUES
  (1, NULL, 'Church', NULL, 'Admin', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, 0, 0000, NULL, 0, 0, 0, 0, NULL, NULL, '2004-08-25 18:00:00', 1, 0, NULL, 0);

-- --------------------------------------------------------

--
-- Table structure for table `pledge_plg`
--

CREATE TABLE `pledge_plg` (
  `plg_plgID` mediumint(9) NOT NULL auto_increment,
  `plg_FamID` mediumint(9) default NULL,
  `plg_PerID` mediumint(9) unsigned default NULL,
  `plg_FYID` mediumint(9) default NULL,
  `plg_date` date default NULL,
  `plg_amount` decimal(8,2) default NULL,
  `plg_installment_amount` decimal(8,2) DEFAULT NULL,
  `plg_first_installment` date DEFAULT NULL,
  `plg_last_installment` date DEFAULT NULL,
  `plg_schedule` enum('Weekly', 'Monthly','Quarterly','Once','Other') default NULL,
  `plg_method` enum('CREDITCARD','CHECK','CASH','BANKDRAFT') default NULL,
  `plg_comment` text,
  `plg_DateLastEdited` date NOT NULL default '2016-01-01',
  `plg_EditedBy` mediumint(9) NOT NULL default '0',
  `plg_PledgeOrPayment` enum('Pledge','Payment') NOT NULL default 'Pledge',
  `plg_fundID` tinyint(3) unsigned default NULL,
  `plg_depID` mediumint(9) unsigned default NULL,
  `plg_CheckNo` bigint(16) unsigned default NULL,
  `plg_Problem` tinyint(1) default NULL,
  `plg_scanString` text,
  `plg_aut_ID` mediumint(9) NOT NULL default '0',
  `plg_aut_Cleared` tinyint(1) NOT NULL default '0',
  `plg_aut_ResultID` mediumint(9) NOT NULL default '0',
  `plg_NonDeductible` decimal(8,2) NOT NULL,
  `plg_GroupKey` VARCHAR( 64 ) NOT NULL,
  `import_batch_id` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY  (`plg_plgID`),
  INDEX `idx_plg_FamID` (`plg_FamID`),
  INDEX `idx_plg_FYID` (`plg_FYID`),
  INDEX `idx_plg_fundID` (`plg_fundID`),
  INDEX `idx_plg_depID` (`plg_depID`),
  INDEX `idx_plg_PerID` (`plg_PerID`),
  INDEX `idx_plg_GroupKey` (`plg_GroupKey`),
  KEY `pledge_plg_import_batch_idx` (`import_batch_id`)
) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci AUTO_INCREMENT=1 ;

--
-- Dumping data for table `pledge_plg`
--

-- --------------------------------------------------------

--
-- Table structure for table `propertytype_prt`
--

CREATE TABLE `propertytype_prt` (
  `prt_ID` mediumint(9) NOT NULL auto_increment,
  `prt_Class` varchar(10) NOT NULL default '',
  `prt_Name` varchar(50) NOT NULL default '',
  `prt_Description` text NOT NULL,
  PRIMARY KEY  (`prt_ID`)
) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci  AUTO_INCREMENT=4 ;

--
-- Dumping data for table `propertytype_prt`
--

INSERT INTO `propertytype_prt` (`prt_ID`, `prt_Class`, `prt_Name`, `prt_Description`) VALUES
  (1, 'p', 'General', 'General Person Properties'),
  (2, 'f', 'General', 'General Family Properties'),
  (3, 'g', 'General', 'General Group Properties');

-- --------------------------------------------------------

--
-- Table structure for table `property_pro`
--

CREATE TABLE `property_pro` (
  `pro_ID` mediumint(8) unsigned NOT NULL auto_increment,
  `pro_Class` varchar(10) NOT NULL default '',
  `pro_prt_ID` mediumint(8) unsigned NOT NULL default '0',
  `pro_Name` varchar(200) NOT NULL default '0',
  `pro_Description` text NOT NULL,
  `pro_Prompt` varchar(255) default NULL,
  PRIMARY KEY  (`pro_ID`)
) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci  AUTO_INCREMENT=4 ;

--
-- Dumping data for table `property_pro`
--

INSERT INTO `property_pro` (`pro_ID`, `pro_Class`, `pro_prt_ID`, `pro_Name`, `pro_Description`, `pro_Prompt`) VALUES
  (1, 'p', 1, 'Disabled', 'has a disability.', 'What is the nature of the disability?'),
  (2, 'f', 2, 'Single Parent', 'is a single-parent household.', ''),
  (3, 'g', 3, 'Youth', 'is youth-oriented.', ''),
  (4, 'p', 1, 'Do Not Email', 'does not receive email.', '');

-- --------------------------------------------------------

--
-- Table structure for table `record2property_r2p`
--

CREATE TABLE `record2property_r2p` (
  `r2p_pro_ID` mediumint(8) unsigned NOT NULL default '0',
  `r2p_record_ID` mediumint(8) unsigned NOT NULL default '0',
  `r2p_Value` text NOT NULL,
  `import_batch_id` int(10) unsigned DEFAULT NULL,
  KEY `record2property_r2p_import_batch_idx` (`import_batch_id`)
) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

--
-- Dumping data for table `record2property_r2p`
--

-- --------------------------------------------------------

--
-- Table structure for table `result_res`
--

CREATE TABLE `result_res` (
  `res_ID` mediumint(9) NOT NULL auto_increment,
  `res_echotype1` text NOT NULL,
  `res_echotype2` text NOT NULL,
  `res_echotype3` text NOT NULL,
  `res_authorization` text NOT NULL,
  `res_order_number` text NOT NULL,
  `res_reference` text NOT NULL,
  `res_status` text NOT NULL,
  `res_avs_result` text NOT NULL,
  `res_security_result` text NOT NULL,
  `res_mac` text NOT NULL,
  `res_decline_code` text NOT NULL,
  `res_tran_date` text NOT NULL,
  `res_merchant_name` text NOT NULL,
  `res_version` text NOT NULL,
  `res_EchoServer` text NOT NULL,
  PRIMARY KEY  (`res_ID`)
) ENGINE=InnoDB CHARACTER SET utf8 COLLATE utf8_unicode_ci AUTO_INCREMENT=1 ;

--
-- Dumping data for table `result_res`
--

-- --------------------------------------------------------

--
-- Table structure for table `userconfig_ucfg`
--

CREATE TABLE `userconfig_ucfg` (
  `ucfg_per_id` mediumint(9) unsigned NOT NULL,
  `ucfg_id` int(11) NOT NULL default '0',
  `ucfg_name` varchar(50) NOT NULL default '',
  `ucfg_value` text,
  `ucfg_type` enum('text','number','date','boolean','textarea') NOT NULL default 'text',
  `ucfg_tooltip` text NOT NULL,
  `ucfg_permission` enum('FALSE','TRUE') NOT NULL default 'FALSE',
  `ucfg_cat` varchar(20) NOT NULL,
  PRIMARY KEY  (`ucfg_per_id`,`ucfg_id`)
) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

--
-- Dumping data for table `userconfig_ucfg`
--

INSERT INTO `userconfig_ucfg` (`ucfg_per_id`, `ucfg_id`, `ucfg_name`, `ucfg_value`, `ucfg_type`, `ucfg_tooltip`, `ucfg_permission`, `ucfg_cat`) VALUES

  (0, 0, 'bEmailMailto', '1', 'boolean', 'User permission to send email via mailto: links', 'TRUE', ''),
  (0, 10, 'bAddEvent', '0', 'boolean', 'Allow user to add new event', 'FALSE', 'SECURITY'),
  (1, 0, 'bEmailMailto', '1', 'boolean', 'User permission to send email via mailto: links', 'TRUE', '');

-- --------------------------------------------------------

--
-- Table structure for table `user_usr`
--

CREATE TABLE `user_usr` (
  `usr_per_ID` mediumint(9) unsigned NOT NULL default '0',
  `usr_Password` varchar(500) NOT NULL default '',
  `usr_NeedPasswordChange` tinyint(1) unsigned NOT NULL default '1',
  `usr_LastLogin` datetime NOT NULL default '2000-01-01 00:00:00',
  `usr_LoginCount` smallint(5) unsigned NOT NULL default '0',
  `usr_FailedLogins` tinyint(3) unsigned NOT NULL default '0',
  `usr_AddRecords` tinyint(1) unsigned NOT NULL default '0',
  `usr_EditRecords` tinyint(1) unsigned NOT NULL default '0',
  `usr_DeleteRecords` tinyint(1) unsigned NOT NULL default '0',
  `usr_ManageGroups` tinyint(1) unsigned NOT NULL default '0',
  `usr_Finance` tinyint(1) unsigned NOT NULL default '0',
  `usr_ManageFundraisers` tinyint(1) unsigned NOT NULL default '0',
  `usr_ManageMinistries` tinyint(1) unsigned NOT NULL default '0',
  `usr_ManageMyMinistries` tinyint(1) unsigned NOT NULL default '0',
  `usr_Notes` tinyint(1) unsigned NOT NULL default '0',
  `usr_Admin` tinyint(1) unsigned NOT NULL default '0',
  `usr_IsOwner` tinyint(1) unsigned NOT NULL default '0',
  `usr_SearchLimit` tinyint(4) default '10',
  `usr_Style` varchar(50) default 'Style.css',
  `usr_showPledges` tinyint(1) NOT NULL default '0',
  `usr_showPayments` tinyint(1) NOT NULL default '0',
  `usr_showSince` date NOT NULL default '2016-01-01',
  `usr_defaultFY` mediumint(9) NOT NULL default '10',
  `usr_currentDeposit` mediumint(9) NOT NULL default '0',
  `usr_UserName` varchar(50) default NULL,
  `usr_apiKey` VARCHAR(255) default NULL,
  `usr_SearchFamily` tinyint(3) default NULL,
  `usr_TwoFactorAuthSecret` VARCHAR(255) NULL,
  `usr_TwoFactorAuthLastKeyTimestamp` INT NULL,
  `usr_TwoFactorAuthRecoveryCodes` TEXT NULL,
  `usr_TwoFactorAuthGracePeriodStart` TIMESTAMP NULL DEFAULT NULL,
  `usr_TwoFactorAuthRequired` tinyint(1) unsigned NOT NULL default '0',
  `usr_LastPortalActivity` datetime default NULL,
  `usr_PortalCalendarToken` VARCHAR(64) default NULL,
  `usr_PortalCalendarSelection` TEXT default NULL,
  PRIMARY KEY  (`usr_per_ID`),
  UNIQUE KEY `usr_UserName` (`usr_UserName`),
  UNIQUE KEY `usr_apiKey` (`usr_apiKey`),
  UNIQUE KEY `usr_PortalCalendarToken` (`usr_PortalCalendarToken`)
) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

--
-- Dumping data for table `user_usr`
--

INSERT INTO `user_usr` (`usr_per_ID`, `usr_Password`, `usr_NeedPasswordChange`, `usr_LastLogin`,
                        `usr_LoginCount`, `usr_FailedLogins`, `usr_AddRecords`, `usr_EditRecords`, `usr_DeleteRecords`,
                        `usr_ManageGroups`, `usr_Finance`, `usr_Notes`, `usr_Admin`, `usr_IsOwner`,
                        `usr_SearchLimit`, `usr_Style`, `usr_showPledges`,
                        `usr_showPayments`, `usr_showSince`, `usr_defaultFY`, `usr_currentDeposit`, `usr_UserName`,
                        `usr_SearchFamily`)
VALUES
  (1, '$2y$12$oBq/URJVlaV58kIVAN9oHuDenAzFz8Xe1GneeFdIWEtNdclehz6Hu', 1, '2016-01-01 00:00:00', 0, 0, 0, 0, 0, 0, 0, 0, 1, 0, 10, 'skin-red', 0, 0, '2016-01-01', 10, 0, 'Admin', 0);

--
-- Table structure for table `user_settings`
--

CREATE TABLE `user_settings` (
  `user_id` mediumint(9) unsigned NOT NULL,
  `setting_name` varchar(50) NOT NULL,
  `setting_value` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_settings`
--

INSERT INTO `user_settings` (`user_id`, `setting_name`, `setting_value`) VALUES
(1, 'ui.style', 'auto');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `user_settings`
--
ALTER TABLE `user_settings`
  ADD PRIMARY KEY (`user_id`,`setting_name`),
  ADD CONSTRAINT `fk_user_settings_user` FOREIGN KEY (`user_id`) REFERENCES `user_usr` (`usr_per_ID`) ON DELETE CASCADE;

-- --------------------------------------------------------

--
-- Table structure for table `whycame_why`
--

CREATE TABLE `whycame_why` (
  `why_ID` mediumint(9) NOT NULL auto_increment,
  `why_per_ID` mediumint(9) NOT NULL default '0',
  `why_join` text NOT NULL,
  `why_come` text NOT NULL,
  `why_suggest` text NOT NULL,
  `why_hearOfUs` text NOT NULL,
  PRIMARY KEY  (`why_ID`)
) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci AUTO_INCREMENT=1 ;

--
-- Fundraiser support added 4/11/2009 Michael Wilt
--

CREATE TABLE `paddlenum_pn` (
  `pn_ID` mediumint(9) unsigned NOT NULL auto_increment,
  `pn_fr_ID` mediumint(9) unsigned,
  `pn_Num` mediumint(9) unsigned,
  `pn_per_ID` mediumint(9) NOT NULL default '0',
  PRIMARY KEY  (`pn_ID`)
) ENGINE=InnoDB CHARACTER SET utf8 COLLATE utf8_unicode_ci AUTO_INCREMENT=1 ;

CREATE TABLE `fundraiser_fr` (
  `fr_ID` mediumint(9) unsigned NOT NULL auto_increment,
  `fr_date` date default NULL,
  `fr_title` varchar(128) NOT NULL,
  `fr_description` text,
  `fr_EnteredBy` smallint(5) unsigned NOT NULL default '0',
  `fr_EnteredDate` date NOT NULL,
  `fr_EndDate` date NULL,
  `fr_Status` varchar(15) default 'Active',
  `fr_GoalAmount` decimal(10,2) NULL,
  `fr_Type` varchar(20) default 'Auction',
  `fr_fund_ID` mediumint(8) unsigned NULL,
  PRIMARY KEY  (`fr_ID`),
  UNIQUE KEY `fr_ID` (`fr_ID`)
) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci AUTO_INCREMENT=1 ;

CREATE TABLE `donateditem_di` (
  `di_ID` mediumint(9) unsigned NOT NULL auto_increment,
  `di_item` varchar(32) NOT NULL,
  `di_FR_ID` mediumint(9) unsigned NOT NULL,
  `di_donor_ID` mediumint(9) NOT NULL default '0',
  `di_buyer_ID` mediumint(9) NOT NULL default '0',
  `di_multibuy` smallint(1) NOT NULL default '0',
  `di_title` varchar(128) NOT NULL,
  `di_description` text,
  `di_sellprice` decimal(8,2) default NULL,
  `di_estprice` decimal(8,2) default NULL,
  `di_minimum` decimal(8,2) default NULL,
  `di_materialvalue` decimal(8,2) default NULL,
  `di_EnteredBy` smallint(5) unsigned NOT NULL default '0',
  `di_EnteredDate` date NOT NULL,
  `di_picture` text,
  PRIMARY KEY  (`di_ID`)
) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci AUTO_INCREMENT=1 ;

CREATE TABLE `multibuy_mb` (
  `mb_ID` mediumint(9) unsigned NOT NULL auto_increment,
  `mb_per_ID` mediumint(9) NOT NULL default '0',
  `mb_item_ID` mediumint(9) NOT NULL default '0',
  `mb_count` decimal(8,0) default NULL,
  PRIMARY KEY  (`mb_ID`)
) ENGINE=InnoDB CHARACTER SET utf8 COLLATE utf8_unicode_ci AUTO_INCREMENT=1 ;

CREATE TABLE `kioskdevice_kdev` (
  `kdev_ID` mediumint(9) unsigned NOT NULL AUTO_INCREMENT,
  `kdev_GUIDHash` char(64) DEFAULT NULL,
  `kdev_Name` varchar(50) DEFAULT NULL,
  `kdev_deviceType` mediumint(9) NOT NULL DEFAULT 0,
  `kdev_lastHeartbeat` TIMESTAMP,
  `kdev_Accepted` BOOLEAN,
  `kdev_PendingCommands` varchar(50),

  PRIMARY KEY  (`kdev_ID`)
) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE `kioskassginment_kasm` (
  `kasm_ID` mediumint(9) unsigned NOT NULL AUTO_INCREMENT,
  `kasm_kdevId` mediumint(9) DEFAULT NULL,
  `kasm_AssignmentType` mediumint(9) DEFAULT NULL,
`kasm_EventId` mediumint(9) DEFAULT 0,

  PRIMARY KEY  (`kasm_ID`),
  UNIQUE KEY `kasm_ID` (`kasm_ID`)
) ENGINE=InnoDB CHARACTER SET utf8 COLLATE utf8_unicode_ci;

CREATE TABLE `tokens` (
  `token` VARCHAR(99) NOT NULL,
  `type` VARCHAR(50) NOT NULL,
  `reference_id` INT(9) NOT NULL,
  `valid_until_date` datetime NULL,
  `remainingUses` INT(2) NULL,
  PRIMARY KEY (`token`)
) ENGINE=InnoDB CHARACTER SET utf8 COLLATE utf8_unicode_ci;

CREATE TABLE `rate_limit_rlm` (
  `rlm_ID`      int(10) unsigned NOT NULL AUTO_INCREMENT,
  `rlm_Bucket`  varchar(64)      NOT NULL,
  `rlm_KeyHash` char(64)         NOT NULL,
  `rlm_Hits`    int(10) unsigned NOT NULL DEFAULT 0,
  `rlm_ResetAt` int(10) unsigned NOT NULL,
  PRIMARY KEY (`rlm_ID`),
  UNIQUE KEY `rlm_bucket_key_uidx` (`rlm_Bucket`, `rlm_KeyHash`),
  KEY `rlm_reset_at_idx` (`rlm_ResetAt`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `locations` (
  `location_id` INT NOT NULL AUTO_INCREMENT,
  `location_typeId` INT NOT NULL,
  `location_name` VARCHAR(256) NOT NULL,
  `location_address` VARCHAR(255) NOT NULL,
  `location_city` VARCHAR(255) NOT NULL,
  `location_state` VARCHAR(45) NOT NULL,
  `location_zip` VARCHAR(45) NOT NULL,
  `location_country` VARCHAR(45) NOT NULL,
  `location_phone` VARCHAR(45) NULL,
  `location_email` VARCHAR(255) NULL,
  `location_timzezone` VARCHAR(45) NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `show_address` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`location_id`)
) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

--
-- Table structure for table `menu_links`
--

CREATE TABLE `menu_links` (
  `linkId` mediumint(8) unsigned NOT NULL AUTO_INCREMENT,
  `linkName` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `linkUri` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `linkOrder` INT NOT NULL,
  PRIMARY KEY (`linkId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table structure for table `pledge_denominations_pdem`
--

CREATE TABLE `pledge_denominations_pdem` (
  `pdem_id`                   mediumint(9) unsigned NOT NULL AUTO_INCREMENT,
  `pdem_plg_GroupKey`         varchar(64)           NOT NULL,
  `plg_depID`                 mediumint(9) unsigned DEFAULT NULL,
  `pdem_denominationID`       mediumint(9) unsigned NOT NULL DEFAULT '0',
  `pdem_denominationQuantity` int(11)               DEFAULT NULL,
  PRIMARY KEY (`pdem_id`),
  KEY `pdem_groupkey_idx`           (`pdem_plg_GroupKey`),
  KEY `pdem_deposit_denom_idx`      (`plg_depID`, `pdem_denominationID`),
  UNIQUE KEY `pdem_groupkey_denom_uidx` (`pdem_plg_GroupKey`, `pdem_denominationID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volunteer Management v2 (#9705) - mirrors the volunteer section of src/mysql/upgrade/7.8.0.sql
-- Ordered so that every foreign-key target already exists.
--

--
-- Table structure for table `volunteer_ministry_vmin`
--

CREATE TABLE `volunteer_ministry_vmin` (
  `vmin_ID`               int(11)               NOT NULL AUTO_INCREMENT,
  `vmin_Name`             varchar(100)          NOT NULL,
  `vmin_Description`      varchar(255)                   DEFAULT NULL,
  `vmin_Active`           tinyint(1) unsigned   NOT NULL DEFAULT 1,
  `vmin_CreatedDate`      datetime              NOT NULL,
  `vmin_CreatedBy_per_ID` mediumint(9) unsigned          DEFAULT NULL,
  `vmin_HelpWanted`       tinyint(1)            NOT NULL DEFAULT 0,
  `vmin_HelpWantedText`   text                           DEFAULT NULL,
  `vmin_SundaySchool`     tinyint(1) unsigned   NOT NULL DEFAULT 0,
  PRIMARY KEY (`vmin_ID`),
  UNIQUE KEY `vmin_name_uidx`  (`vmin_Name`),
  KEY `vmin_active_idx`        (`vmin_Active`),
  KEY `vmin_created_by_idx`    (`vmin_CreatedBy_per_ID`),
  CONSTRAINT `fk_vmin_created_by` FOREIGN KEY (`vmin_CreatedBy_per_ID`)
      REFERENCES `person_per` (`per_ID`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table structure for table `volunteer_team_vtem`
--

CREATE TABLE `volunteer_team_vtem` (
  `vtem_ID`          int(11)             NOT NULL AUTO_INCREMENT,
  `vtem_vmin_ID`     int(11)             NOT NULL,
  `vtem_Name`        varchar(100)        NOT NULL,
  `vtem_Description` varchar(255)                 DEFAULT NULL,
  `vtem_Active`      tinyint(1) unsigned NOT NULL DEFAULT 1,
  -- D23: the Sunday School class this team staffs; qualifications write its Teacher role.
  `vtem_grp_ID`      mediumint(8) unsigned          DEFAULT NULL,
  PRIMARY KEY (`vtem_ID`),
  UNIQUE KEY `vtem_ministry_name_uidx` (`vtem_vmin_ID`, `vtem_Name`),
  UNIQUE KEY `vtem_class_group_uidx`   (`vtem_grp_ID`),
  KEY `vtem_ministry_idx`              (`vtem_vmin_ID`),
  CONSTRAINT `fk_vtem_ministry` FOREIGN KEY (`vtem_vmin_ID`)
      REFERENCES `volunteer_ministry_vmin` (`vmin_ID`) ON DELETE CASCADE,
  CONSTRAINT `fk_vtem_class_group` FOREIGN KEY (`vtem_grp_ID`)
      REFERENCES `group_grp` (`grp_ID`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table structure for table `volunteer_position_vpos`
--

CREATE TABLE `volunteer_position_vpos` (
  `vpos_ID`          int(11)             NOT NULL AUTO_INCREMENT,
  `vpos_vmin_ID`     int(11)             NOT NULL,
  `vpos_vtem_ID`     int(11)             NOT NULL,
  `vpos_Name`        varchar(100)        NOT NULL,
  `vpos_Description` varchar(255)                 DEFAULT NULL,
  `vpos_Active`      tinyint(1) unsigned NOT NULL DEFAULT 1,
  `vpos_Recruiting`  tinyint(1)          NOT NULL DEFAULT 0,
  `vpos_SelfAssignable` tinyint(1)        NOT NULL DEFAULT 1,
  `vpos_Order`       int(11)             NOT NULL DEFAULT 0,
  PRIMARY KEY (`vpos_ID`),
  UNIQUE KEY `vpos_ministry_team_name_uidx` (`vpos_vmin_ID`, `vpos_vtem_ID`, `vpos_Name`),
  KEY `vpos_ministry_active_idx`            (`vpos_vmin_ID`, `vpos_Active`),
  KEY `vpos_team_idx`                       (`vpos_vtem_ID`),
  CONSTRAINT `fk_vpos_ministry` FOREIGN KEY (`vpos_vmin_ID`)
      REFERENCES `volunteer_ministry_vmin` (`vmin_ID`) ON DELETE CASCADE,
  CONSTRAINT `fk_vpos_team` FOREIGN KEY (`vpos_vtem_ID`)
      REFERENCES `volunteer_team_vtem` (`vtem_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table structure for table `volunteer_qualification_vqal`
--

CREATE TABLE `volunteer_qualification_vqal` (
  `vqal_ID`               int(11)               NOT NULL AUTO_INCREMENT,
  `vqal_per_ID`           mediumint(9) unsigned NOT NULL,
  `vqal_vpos_ID`          int(11)               NOT NULL,
  `vqal_Active`           tinyint(1) unsigned   NOT NULL DEFAULT 1,
  `vqal_GrantedDate`      datetime              NOT NULL,
  `vqal_GrantedBy_per_ID` mediumint(9) unsigned          DEFAULT NULL,
  `vqal_Notes`            varchar(255)                   DEFAULT NULL,
  PRIMARY KEY (`vqal_ID`),
  UNIQUE KEY `vqal_person_position_uidx` (`vqal_per_ID`, `vqal_vpos_ID`),
  KEY `vqal_position_active_idx`         (`vqal_vpos_ID`, `vqal_Active`),
  KEY `vqal_person_idx`                  (`vqal_per_ID`),
  KEY `vqal_granted_by_idx`              (`vqal_GrantedBy_per_ID`),
  CONSTRAINT `fk_vqal_person` FOREIGN KEY (`vqal_per_ID`)
      REFERENCES `person_per` (`per_ID`) ON DELETE CASCADE,
  CONSTRAINT `fk_vqal_position` FOREIGN KEY (`vqal_vpos_ID`)
      REFERENCES `volunteer_position_vpos` (`vpos_ID`) ON DELETE CASCADE,
  CONSTRAINT `fk_vqal_granted_by` FOREIGN KEY (`vqal_GrantedBy_per_ID`)
      REFERENCES `person_per` (`per_ID`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table structure for table `volunteer_schedule_vsch`
--

CREATE TABLE `volunteer_schedule_vsch` (
  `vsch_ID`                int(11)                                        NOT NULL AUTO_INCREMENT,
  `vsch_vmin_ID`           int(11)                                        NOT NULL,
  `vsch_vtem_ID`           int(11)                                        NOT NULL,
  `vsch_Name`              varchar(100)                                   NOT NULL,
  `vsch_LinkMode`          enum('event_type','class','ministry','event')  NOT NULL,
  `vsch_event_type_id`     int(11)                                                 DEFAULT NULL,
  `vsch_TitleFilter`       varchar(255)                                            DEFAULT NULL,
  `vsch_grp_ID`            mediumint(8) unsigned                                   DEFAULT NULL,
  `vsch_event_id`          int(11)                                                 DEFAULT NULL,
  `vsch_StartOffsetMinutes` int(11)                                       NOT NULL DEFAULT 0,
  `vsch_EndOffsetMinutes`  int(11)                                        NOT NULL DEFAULT 0,
  `vsch_WindowStart`       date                                           NOT NULL,
  `vsch_WindowEnd`         date                                                    DEFAULT NULL,
  `vsch_Active`            tinyint(1) unsigned                            NOT NULL DEFAULT 1,
  `vsch_OneOff`            tinyint(1) unsigned                            NOT NULL DEFAULT 0,
  PRIMARY KEY (`vsch_ID`),
  KEY `vsch_ministry_idx`      (`vsch_vmin_ID`),
  KEY `vsch_team_idx`          (`vsch_vtem_ID`),
  KEY `vsch_type_idx`          (`vsch_event_type_id`),
  KEY `vsch_group_idx`         (`vsch_grp_ID`),
  KEY `vsch_event_idx`         (`vsch_event_id`),
  KEY `vsch_active_window_idx` (`vsch_Active`, `vsch_WindowStart`),
  CONSTRAINT `fk_vsch_ministry` FOREIGN KEY (`vsch_vmin_ID`)
      REFERENCES `volunteer_ministry_vmin` (`vmin_ID`) ON DELETE CASCADE,
  CONSTRAINT `fk_vsch_team` FOREIGN KEY (`vsch_vtem_ID`)
      REFERENCES `volunteer_team_vtem` (`vtem_ID`) ON DELETE CASCADE,
  CONSTRAINT `fk_vsch_event_type` FOREIGN KEY (`vsch_event_type_id`)
      REFERENCES `event_types` (`type_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_vsch_group` FOREIGN KEY (`vsch_grp_ID`)
      REFERENCES `group_grp` (`grp_ID`) ON DELETE SET NULL,
  CONSTRAINT `fk_vsch_event` FOREIGN KEY (`vsch_event_id`)
      REFERENCES `events_event` (`event_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table structure for table `volunteer_occurrence_vocc`
--

CREATE TABLE `volunteer_occurrence_vocc` (
  `vocc_ID`             int(11)                          NOT NULL AUTO_INCREMENT,
  `vocc_vsch_ID`        int(11)                          NOT NULL,
  `vocc_event_id`       int(11)                                   DEFAULT NULL,
  `vocc_OccurrenceDate` date                             NOT NULL,
  `vocc_Status`         enum('scheduled','cancelled')    NOT NULL DEFAULT 'scheduled',
  `vocc_Notes`          varchar(255)                              DEFAULT NULL,
  `vocc_GeneratedDate`  datetime                         NOT NULL,
  PRIMARY KEY (`vocc_ID`),
  UNIQUE KEY `vocc_schedule_event_uidx` (`vocc_vsch_ID`, `vocc_event_id`),
  KEY `vocc_date_idx`  (`vocc_OccurrenceDate`),
  KEY `vocc_event_idx` (`vocc_event_id`),
  CONSTRAINT `fk_vocc_schedule` FOREIGN KEY (`vocc_vsch_ID`)
      REFERENCES `volunteer_schedule_vsch` (`vsch_ID`) ON DELETE CASCADE,
  -- Nullable only so a deleted event leaves the service history behind (D20),
  -- VolunteerScheduleService sets it on every insert.
  CONSTRAINT `fk_vocc_event` FOREIGN KEY (`vocc_event_id`)
      REFERENCES `events_event` (`event_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table structure for table `volunteer_requirement_vreq`
--

CREATE TABLE `volunteer_requirement_vreq` (
  `vreq_ID`       int(11)      NOT NULL AUTO_INCREMENT,
  `vreq_vsch_ID`  int(11)               DEFAULT NULL,
  `vreq_vocc_ID`  int(11)               DEFAULT NULL,
  `vreq_vpos_ID`  int(11)      NOT NULL,
  `vreq_MinCount` int(11)      NOT NULL DEFAULT 1,
  `vreq_MaxCount` int(11)               DEFAULT NULL,
  `vreq_Notes`    varchar(255)          DEFAULT NULL,
  PRIMARY KEY (`vreq_ID`),
  UNIQUE KEY `vreq_schedule_position_uidx`   (`vreq_vsch_ID`, `vreq_vpos_ID`),
  UNIQUE KEY `vreq_occurrence_position_uidx` (`vreq_vocc_ID`, `vreq_vpos_ID`),
  KEY `vreq_position_idx`                    (`vreq_vpos_ID`),
  CONSTRAINT `fk_vreq_schedule` FOREIGN KEY (`vreq_vsch_ID`)
      REFERENCES `volunteer_schedule_vsch` (`vsch_ID`) ON DELETE CASCADE,
  CONSTRAINT `fk_vreq_occurrence` FOREIGN KEY (`vreq_vocc_ID`)
      REFERENCES `volunteer_occurrence_vocc` (`vocc_ID`) ON DELETE CASCADE,
  CONSTRAINT `fk_vreq_position` FOREIGN KEY (`vreq_vpos_ID`)
      REFERENCES `volunteer_position_vpos` (`vpos_ID`) ON DELETE CASCADE,
  -- Exactly one parent: a template requirement belongs to a schedule, an
  -- override to an occurrence, never both and never neither. Enforced on
  -- MariaDB 10.2.1+ / MySQL 8.0.16+; parsed and ignored by MySQL 5.7.
  CONSTRAINT `vreq_one_parent_chk`
      CHECK ((`vreq_vsch_ID` IS NULL) <> (`vreq_vocc_ID` IS NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table structure for table `volunteer_requirement_default_vrdf`
--

CREATE TABLE `volunteer_requirement_default_vrdf` (
  `vrdf_ID`           int(11)               NOT NULL AUTO_INCREMENT,
  `vrdf_vreq_ID`      int(11)               NOT NULL,
  `vrdf_per_ID`       mediumint(9) unsigned NOT NULL,
  `vrdf_Accepted`     tinyint(1) unsigned   NOT NULL DEFAULT 0,
  `vrdf_SetBy_per_ID` mediumint(9) unsigned          DEFAULT NULL,
  `vrdf_Sort`         smallint(6)           NOT NULL DEFAULT 0,
  PRIMARY KEY (`vrdf_ID`),
  UNIQUE KEY `vrdf_requirement_person_uidx` (`vrdf_vreq_ID`, `vrdf_per_ID`),
  KEY `vrdf_person_idx`                     (`vrdf_per_ID`),
  KEY `vrdf_set_by_idx`                     (`vrdf_SetBy_per_ID`),
  CONSTRAINT `fk_vrdf_requirement` FOREIGN KEY (`vrdf_vreq_ID`)
      REFERENCES `volunteer_requirement_vreq` (`vreq_ID`) ON DELETE CASCADE,
  CONSTRAINT `fk_vrdf_person` FOREIGN KEY (`vrdf_per_ID`)
      REFERENCES `person_per` (`per_ID`) ON DELETE CASCADE,
  CONSTRAINT `fk_vrdf_set_by` FOREIGN KEY (`vrdf_SetBy_per_ID`)
      REFERENCES `person_per` (`per_ID`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table structure for table `volunteer_assignment_vasg`
--

CREATE TABLE `volunteer_assignment_vasg` (
  `vasg_ID`                int(11)               NOT NULL AUTO_INCREMENT,
  `vasg_vocc_ID`           int(11)               NOT NULL,
  `vasg_vpos_ID`           int(11)               NOT NULL,
  `vasg_per_ID`            mediumint(9) unsigned NOT NULL,
  `vasg_vreq_ID`           int(11)                        DEFAULT NULL,
  `vasg_Status`            enum('pending','accepted','declined','cancelled','substituted','completed')
                                                 NOT NULL DEFAULT 'pending',
  `vasg_Source`            enum('coordinator','self_signup','substitute')
                                                 NOT NULL DEFAULT 'coordinator',
  `vasg_AssignedDate`      datetime              NOT NULL,
  `vasg_AssignedBy_per_ID` mediumint(9) unsigned          DEFAULT NULL,
  `vasg_RespondedDate`     datetime                       DEFAULT NULL,
  `vasg_Replaces_vasg_ID`  int(11)                        DEFAULT NULL,
  `vasg_Notes`             varchar(255)                   DEFAULT NULL,
  PRIMARY KEY (`vasg_ID`),
  UNIQUE KEY `vasg_occ_pos_per_uidx` (`vasg_vocc_ID`, `vasg_vpos_ID`, `vasg_per_ID`),
  KEY `vasg_occurrence_idx`     (`vasg_vocc_ID`, `vasg_Status`),
  KEY `vasg_person_status_idx`  (`vasg_per_ID`, `vasg_Status`),
  KEY `vasg_position_idx`       (`vasg_vpos_ID`),
  KEY `vasg_requirement_idx`    (`vasg_vreq_ID`),
  KEY `vasg_assigned_by_idx`    (`vasg_AssignedBy_per_ID`),
  KEY `vasg_replaces_idx`       (`vasg_Replaces_vasg_ID`),
  CONSTRAINT `fk_vasg_occurrence` FOREIGN KEY (`vasg_vocc_ID`)
      REFERENCES `volunteer_occurrence_vocc` (`vocc_ID`) ON DELETE CASCADE,
  CONSTRAINT `fk_vasg_position` FOREIGN KEY (`vasg_vpos_ID`)
      REFERENCES `volunteer_position_vpos` (`vpos_ID`) ON DELETE RESTRICT,
  CONSTRAINT `fk_vasg_person` FOREIGN KEY (`vasg_per_ID`)
      REFERENCES `person_per` (`per_ID`) ON DELETE CASCADE,
  CONSTRAINT `fk_vasg_requirement` FOREIGN KEY (`vasg_vreq_ID`)
      REFERENCES `volunteer_requirement_vreq` (`vreq_ID`) ON DELETE SET NULL,
  CONSTRAINT `fk_vasg_assigned_by` FOREIGN KEY (`vasg_AssignedBy_per_ID`)
      REFERENCES `person_per` (`per_ID`) ON DELETE SET NULL,
  CONSTRAINT `fk_vasg_replaces` FOREIGN KEY (`vasg_Replaces_vasg_ID`)
      REFERENCES `volunteer_assignment_vasg` (`vasg_ID`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table structure for table `volunteer_response_vrsp`
--

CREATE TABLE `volunteer_response_vrsp` (
  `vrsp_ID`           int(11)               NOT NULL AUTO_INCREMENT,
  `vrsp_vasg_ID`      int(11)               NOT NULL,
  `vrsp_per_ID`       mediumint(9) unsigned NOT NULL,
  `vrsp_Response`     enum('accepted','declined','cancelled','substitute_proposed','substitute_approved','substitute_rejected','substitute_withdrawn')
                                            NOT NULL,
  `vrsp_ResponseDate` datetime              NOT NULL,
  `vrsp_Channel`      enum('web','coordinator') NOT NULL DEFAULT 'web',
  `vrsp_Comment`      varchar(255)                   DEFAULT NULL,
  PRIMARY KEY (`vrsp_ID`),
  KEY `vrsp_assignment_idx` (`vrsp_vasg_ID`, `vrsp_ResponseDate`),
  KEY `vrsp_person_idx`     (`vrsp_per_ID`),
  CONSTRAINT `fk_vrsp_assignment` FOREIGN KEY (`vrsp_vasg_ID`)
      REFERENCES `volunteer_assignment_vasg` (`vasg_ID`) ON DELETE CASCADE,
  CONSTRAINT `fk_vrsp_person` FOREIGN KEY (`vrsp_per_ID`)
      REFERENCES `person_per` (`per_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table structure for table `volunteer_swap_vswp`
--

CREATE TABLE `volunteer_swap_vswp` (
  `vswp_ID`               int(11)               NOT NULL AUTO_INCREMENT,
  `vswp_vasg_ID`          int(11)               NOT NULL,
  `vswp_ProposedBy_per_ID` mediumint(9) unsigned NOT NULL,
  `vswp_Proposed_per_ID`  mediumint(9) unsigned NOT NULL,
  `vswp_Status`           enum('proposed','approved','rejected','withdrawn') NOT NULL DEFAULT 'proposed',
  `vswp_ProposedDate`     datetime              NOT NULL,
  `vswp_DecidedDate`      datetime                       DEFAULT NULL,
  `vswp_DecidedBy_per_ID` mediumint(9) unsigned          DEFAULT NULL,
  `vswp_Comment`          varchar(255)                   DEFAULT NULL,
  PRIMARY KEY (`vswp_ID`),
  KEY `vswp_assignment_status_idx` (`vswp_vasg_ID`, `vswp_Status`),
  KEY `vswp_proposed_person_idx`   (`vswp_Proposed_per_ID`),
  KEY `vswp_proposed_by_idx`       (`vswp_ProposedBy_per_ID`),
  KEY `vswp_decided_by_idx`        (`vswp_DecidedBy_per_ID`),
  CONSTRAINT `fk_vswp_assignment` FOREIGN KEY (`vswp_vasg_ID`)
      REFERENCES `volunteer_assignment_vasg` (`vasg_ID`) ON DELETE CASCADE,
  CONSTRAINT `fk_vswp_proposed_by` FOREIGN KEY (`vswp_ProposedBy_per_ID`)
      REFERENCES `person_per` (`per_ID`) ON DELETE CASCADE,
  CONSTRAINT `fk_vswp_proposed_person` FOREIGN KEY (`vswp_Proposed_per_ID`)
      REFERENCES `person_per` (`per_ID`) ON DELETE CASCADE,
  CONSTRAINT `fk_vswp_decided_by` FOREIGN KEY (`vswp_DecidedBy_per_ID`)
      REFERENCES `person_per` (`per_ID`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table structure for table `volunteer_notification_vntf`
--

CREATE TABLE `volunteer_notification_vntf` (
  `vntf_ID`              int(11)               NOT NULL AUTO_INCREMENT,
  `vntf_Type`            enum('assignment','reminder','decline_alert','gap_alert','signup_confirm','swap_proposed','swap_resolved','help_offer','pool_add')
                                               NOT NULL,
  `vntf_Channel`         enum('email')         NOT NULL DEFAULT 'email',
  `vntf_per_ID`          mediumint(9) unsigned NOT NULL,
  `vntf_vasg_ID`         int(11)                        DEFAULT NULL,
  `vntf_vocc_ID`         int(11)                        DEFAULT NULL,
  -- D19: opaque, type-specific context for a row that hangs off NEITHER an assignment
  -- nor an occurrence. `help_offer` is the first such type — it is about a ministry and
  -- a person, and the one fact the message needs ("were they already in the pool?") is
  -- true only at the moment of the click and cannot be recomputed at delivery time.
  -- JSON, read only by the type that wrote it.
  `vntf_Context`         varchar(190)                   DEFAULT NULL,
  `vntf_DedupeKey`       varchar(190)          NOT NULL,
  `vntf_ScheduledFor`    datetime              NOT NULL,
  `vntf_Status`          enum('pending','sent','failed','skipped') NOT NULL DEFAULT 'pending',
  `vntf_Attempts`        int(11)               NOT NULL DEFAULT 0,
  `vntf_LastAttemptDate` datetime                       DEFAULT NULL,
  `vntf_SentDate`        datetime                       DEFAULT NULL,
  `vntf_LastError`       varchar(255)                   DEFAULT NULL,
  PRIMARY KEY (`vntf_ID`),
  UNIQUE KEY `vntf_dedupe_uidx` (`vntf_DedupeKey`),
  KEY `vntf_due_idx`            (`vntf_Status`, `vntf_ScheduledFor`),
  KEY `vntf_assignment_idx`     (`vntf_vasg_ID`),
  KEY `vntf_person_idx`         (`vntf_per_ID`),
  KEY `vntf_occurrence_idx`     (`vntf_vocc_ID`),
  CONSTRAINT `fk_vntf_person` FOREIGN KEY (`vntf_per_ID`)
      REFERENCES `person_per` (`per_ID`) ON DELETE CASCADE,
  CONSTRAINT `fk_vntf_assignment` FOREIGN KEY (`vntf_vasg_ID`)
      REFERENCES `volunteer_assignment_vasg` (`vasg_ID`) ON DELETE CASCADE,
  CONSTRAINT `fk_vntf_occurrence` FOREIGN KEY (`vntf_vocc_ID`)
      REFERENCES `volunteer_occurrence_vocc` (`vocc_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table structure for table `volunteer_scope_vscp`
--

CREATE TABLE `volunteer_scope_vscp` (
  `vscp_ID`               int(11)                 NOT NULL AUTO_INCREMENT,
  `vscp_per_ID`           mediumint(9) unsigned   NOT NULL,
  `vscp_ScopeType`        enum('ministry','team') NOT NULL,
  `vscp_ScopeId`          int(11)                 NOT NULL,
  `vscp_GrantedDate`      datetime                NOT NULL,
  `vscp_GrantedBy_per_ID` mediumint(9) unsigned            DEFAULT NULL,
  PRIMARY KEY (`vscp_ID`),
  UNIQUE KEY `vscp_person_scope_uidx` (`vscp_per_ID`, `vscp_ScopeType`, `vscp_ScopeId`),
  KEY `vscp_person_idx`               (`vscp_per_ID`),
  KEY `vscp_scope_idx`                (`vscp_ScopeType`, `vscp_ScopeId`),
  KEY `vscp_granted_by_idx`           (`vscp_GrantedBy_per_ID`),
  CONSTRAINT `fk_vscp_person` FOREIGN KEY (`vscp_per_ID`)
      REFERENCES `person_per` (`per_ID`) ON DELETE CASCADE,
  CONSTRAINT `fk_vscp_granted_by` FOREIGN KEY (`vscp_GrantedBy_per_ID`)
      REFERENCES `person_per` (`per_ID`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volunteer v2 (#9713): the events_event -> volunteer_ministry_vmin ownership link.
--
-- Declared here rather than inside the events_event CREATE TABLE because that table is
-- created hundreds of lines before volunteer_ministry_vmin exists. ON DELETE SET NULL so
-- deleting a ministry never deletes church events (design §2.16).
--
ALTER TABLE `events_event`
    ADD CONSTRAINT `events_event_FK_ministry` FOREIGN KEY (`event_ministry_id`)
    REFERENCES `volunteer_ministry_vmin` (`vmin_ID`) ON DELETE SET NULL;

--
-- Volunteer v2 (D19): the group_grp -> volunteer_ministry_vmin ownership link.
--
-- Declared here rather than inside the group_grp CREATE TABLE because that table is
-- created long before volunteer_ministry_vmin exists. ON DELETE SET NULL so a cascade
-- can never remove a church group; the ministry-deletion path removes the pool group
-- explicitly instead (design D19).
--
ALTER TABLE `group_grp`
    ADD CONSTRAINT `group_grp_FK_ministry` FOREIGN KEY (`grp_ministry_id`)
    REFERENCES `volunteer_ministry_vmin` (`vmin_ID`) ON DELETE SET NULL;

--
-- Member Portal (#9866 / #9869): the calendars -> volunteer_ministry_vmin ownership link.
--
-- Declared here rather than inside the calendars CREATE TABLE because that table is created
-- long before volunteer_ministry_vmin exists. ON DELETE SET NULL so a cascade can never remove
-- a church calendar; the ministry-deletion path removes the ministry's own calendar explicitly
-- instead (design §5.3).
--
ALTER TABLE `calendars`
    ADD CONSTRAINT `calendars_ministry_fk` FOREIGN KEY (`ministry_id`)
    REFERENCES `volunteer_ministry_vmin` (`vmin_ID`) ON DELETE SET NULL;

--
-- Table structure for table `volunteer_calendar_vcal`
-- Volunteer v2 (D25): church calendars opened to a ministry. int(11) to match calendars.calendar_id.
--

CREATE TABLE `volunteer_calendar_vcal` (
  `vcal_calendar_id` int(11) NOT NULL,
  `vcal_vmin_ID`     int(11) NOT NULL,
  PRIMARY KEY (`vcal_calendar_id`, `vcal_vmin_ID`),
  KEY `vcal_ministry_idx` (`vcal_vmin_ID`),
  CONSTRAINT `fk_vcal_calendar` FOREIGN KEY (`vcal_calendar_id`)
      REFERENCES `calendars` (`calendar_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_vcal_ministry` FOREIGN KEY (`vcal_vmin_ID`)
      REFERENCES `volunteer_ministry_vmin` (`vmin_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `import_batch` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `source_file` varchar(255) NOT NULL,
  `record_counts` text DEFAULT NULL,
  `report` text DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `finance_import_receipt_fir` (
  `fir_id` varchar(32) NOT NULL,
  `fir_user_id` mediumint(9) unsigned NOT NULL,
  `fir_created_at` datetime NOT NULL,
  `fir_summary` mediumtext NOT NULL,
  PRIMARY KEY (`fir_id`),
  KEY `idx_fir_user_created` (`fir_user_id`, `fir_created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `report_preset_rpp` (
  `rpp_ID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `rpp_per_ID` mediumint(9) unsigned NOT NULL,
  `rpp_report` varchar(64) NOT NULL,
  `rpp_name` varchar(100) NOT NULL,
  `rpp_options` mediumtext NOT NULL,
  PRIMARY KEY (`rpp_ID`),
  UNIQUE KEY `uq_rpp_user_report_name` (`rpp_per_ID`, `rpp_report`, `rpp_name`),
  CONSTRAINT `fk_report_preset_user` FOREIGN KEY (`rpp_per_ID`) REFERENCES `user_usr` (`usr_per_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `family_relationship_famrel` (
  `famrel_ID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `famrel_fam_ID` mediumint(9) unsigned NOT NULL,
  `famrel_related_fam_ID` mediumint(9) unsigned NOT NULL,
  `famrel_type` varchar(20) NOT NULL,
  PRIMARY KEY (`famrel_ID`),
  UNIQUE KEY `famrel_pair_uidx` (`famrel_fam_ID`, `famrel_related_fam_ID`),
  KEY `famrel_related_fam_idx` (`famrel_related_fam_ID`),
  CONSTRAINT `fk_famrel_family` FOREIGN KEY (`famrel_fam_ID`) REFERENCES `family_fam` (`fam_ID`) ON DELETE CASCADE,
  CONSTRAINT `fk_famrel_related_family` FOREIGN KEY (`famrel_related_fam_ID`) REFERENCES `family_fam` (`fam_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `email_log_eml` (
  `eml_ID`        int(10) unsigned      NOT NULL AUTO_INCREMENT,
  `eml_per_ID`    mediumint(9) unsigned DEFAULT NULL,
  `eml_fam_ID`    mediumint(9) unsigned DEFAULT NULL,
  `eml_usr_ID`    mediumint(9) unsigned DEFAULT NULL,
  `eml_Address`   varchar(255)          NOT NULL,
  `eml_Kind`      varchar(50)           NOT NULL,
  `eml_Subject`   varchar(255)          NOT NULL DEFAULT '',
  `eml_Body`      longtext              DEFAULT NULL,
  `eml_Status`    varchar(20)           NOT NULL,
  `eml_Error`     text                  DEFAULT NULL,
  `eml_MessageID` varchar(255)          DEFAULT NULL,
  `eml_DateSent`  datetime              NOT NULL,
  `eml_Batch`       varchar(32)         DEFAULT NULL,
  `eml_Attempts`    tinyint(3) unsigned NOT NULL DEFAULT 0,
  `eml_NextAttempt` datetime            DEFAULT NULL,
  PRIMARY KEY (`eml_ID`),
  KEY `idx_eml_per_ID`   (`eml_per_ID`),
  KEY `idx_eml_fam_ID`   (`eml_fam_ID`),
  KEY `idx_eml_DateSent` (`eml_DateSent`),
  KEY `idx_eml_Status`   (`eml_Status`),
  KEY `idx_eml_Batch`    (`eml_Batch`),
  CONSTRAINT `fk_eml_person` FOREIGN KEY (`eml_per_ID`)
      REFERENCES `person_per` (`per_ID`) ON DELETE CASCADE,
  CONSTRAINT `fk_eml_family` FOREIGN KEY (`eml_fam_ID`)
      REFERENCES `family_fam` (`fam_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Member sign-in (#10463, design docs/member-sign-in-design.md §13): person-keyed
-- sign-in state, email sign-in requests, remembered devices, passkeys, given portal
-- grants and the sign-in audit. Mirrored in 7.8.3-member-sign-in.sql.
--

CREATE TABLE `person_signin_psi` (
  `psi_per_ID`            mediumint(9) unsigned NOT NULL,
  `psi_SessionVersion`    int(11)               NOT NULL DEFAULT 0,
  `psi_SignInDisabled`    tinyint(1) unsigned   NOT NULL DEFAULT 0,
  `psi_DisabledBy_usr_ID` mediumint(9) unsigned          DEFAULT NULL,
  `psi_DisabledAt`        datetime                       DEFAULT NULL,
  `psi_DisabledReason`    varchar(255)                   DEFAULT NULL,
  `psi_ProvenEmail`       varchar(255)                   DEFAULT NULL,
  `psi_ProvenAt`          datetime                       DEFAULT NULL,
  `psi_UnconfirmedEmail`  varchar(255)                   DEFAULT NULL,
  `psi_UnconfirmedSource` varchar(32)                    DEFAULT NULL,
  `psi_UnconfirmedAt`     datetime                       DEFAULT NULL,
  `psi_FirstSignIn`       datetime                       DEFAULT NULL,
  `psi_LastSignIn`        datetime                       DEFAULT NULL,
  `psi_LastMethod`        varchar(20)                    DEFAULT NULL,
  `psi_LastActivity`      datetime                       DEFAULT NULL,
  `psi_CalendarToken`     varchar(71)                    DEFAULT NULL,
  `psi_CalendarSelection` text                           DEFAULT NULL,
  `psi_Language`          varchar(20)                    DEFAULT NULL,
  `psi_FirstWalk`         varchar(20)                    DEFAULT NULL,
  PRIMARY KEY (`psi_per_ID`),
  UNIQUE KEY `psi_calendar_token_uidx` (`psi_CalendarToken`),
  KEY `psi_last_signin_idx`            (`psi_LastSignIn`),
  CONSTRAINT `fk_psi_person` FOREIGN KEY (`psi_per_ID`)
      REFERENCES `person_per` (`per_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `person_signin_request_psr` (
  `psr_ID`          int(11)               NOT NULL AUTO_INCREMENT,
  `psr_per_ID`      mediumint(9) unsigned NOT NULL,
  `psr_Email`       varchar(255)          NOT NULL,
  `psr_TokenHash`   char(64)              NOT NULL,
  `psr_CodeHash`    char(64)              NOT NULL,
  `psr_BrowserHash` char(64)              NOT NULL,
  `psr_Attempts`    int(11)               NOT NULL DEFAULT 0,
  `psr_CreatedAt`   datetime              NOT NULL,
  `psr_ExpiresAt`   datetime              NOT NULL,
  `psr_UsedAt`      datetime                       DEFAULT NULL,
  `psr_CancelledAt` datetime                       DEFAULT NULL,
  PRIMARY KEY (`psr_ID`),
  UNIQUE KEY `psr_token_uidx` (`psr_TokenHash`),
  KEY `psr_person_idx`        (`psr_per_ID`),
  KEY `psr_expires_idx`       (`psr_ExpiresAt`),
  CONSTRAINT `fk_psr_person` FOREIGN KEY (`psr_per_ID`)
      REFERENCES `person_per` (`per_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `person_email_change_pec` (
  `pec_ID`          int(11)                  NOT NULL AUTO_INCREMENT,
  `pec_per_ID`      mediumint(9) unsigned    NOT NULL,
  `pec_Kind`        enum('change','confirm') NOT NULL,
  `pec_Email`       varchar(100)             NOT NULL,
  `pec_TokenHash`   char(64)                 NOT NULL,
  `pec_CreatedAt`   datetime                 NOT NULL,
  `pec_ExpiresAt`   datetime                 NOT NULL,
  `pec_UsedAt`      datetime                          DEFAULT NULL,
  `pec_CancelledAt` datetime                          DEFAULT NULL,
  PRIMARY KEY (`pec_ID`),
  UNIQUE KEY `pec_token_uidx` (`pec_TokenHash`),
  KEY `pec_person_idx`        (`pec_per_ID`),
  CONSTRAINT `fk_pec_person` FOREIGN KEY (`pec_per_ID`)
      REFERENCES `person_per` (`per_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `person_device_pdv` (
  `pdv_ID`         int(11)                 NOT NULL AUTO_INCREMENT,
  `pdv_per_ID`     mediumint(9) unsigned   NOT NULL,
  `pdv_TokenHash`  char(64)                NOT NULL,
  `pdv_Kind`       enum('browser','app')   NOT NULL DEFAULT 'browser',
  `pdv_Label`      varchar(255)                     DEFAULT NULL,
  `pdv_CreatedAt`  datetime                NOT NULL,
  `pdv_LastUsedAt` datetime                         DEFAULT NULL,
  `pdv_ExpiresAt`  datetime                NOT NULL,
  `pdv_RevokedAt`  datetime                         DEFAULT NULL,
  `pdv_PreviousTokenHash`  char(64)                 DEFAULT NULL,
  `pdv_PreviousValidUntil` datetime                 DEFAULT NULL,
  PRIMARY KEY (`pdv_ID`),
  UNIQUE KEY `pdv_token_uidx` (`pdv_TokenHash`),
  KEY `pdv_person_idx`        (`pdv_per_ID`),
  KEY `pdv_previous_token_idx` (`pdv_PreviousTokenHash`),
  CONSTRAINT `fk_pdv_person` FOREIGN KEY (`pdv_per_ID`)
      REFERENCES `person_per` (`per_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `person_passkey_ppk` (
  `ppk_ID`             int(11)               NOT NULL AUTO_INCREMENT,
  `ppk_per_ID`         mediumint(9) unsigned NOT NULL,
  `ppk_CredentialId`   text                  NOT NULL,
  `ppk_CredentialHash` char(64)              NOT NULL,
  `ppk_PublicKey`      text                  NOT NULL,
  `ppk_SignCount`      bigint(20)            NOT NULL DEFAULT 0,
  `ppk_UserHandle`     varchar(128)                   DEFAULT NULL,
  `ppk_Transports`     varchar(255)                   DEFAULT NULL,
  `ppk_Label`          varchar(255)                   DEFAULT NULL,
  `ppk_CreatedAt`      datetime              NOT NULL,
  `ppk_LastUsedAt`     datetime                       DEFAULT NULL,
  PRIMARY KEY (`ppk_ID`),
  UNIQUE KEY `ppk_credential_uidx` (`ppk_CredentialHash`),
  KEY `ppk_person_idx`             (`ppk_per_ID`),
  CONSTRAINT `fk_ppk_person` FOREIGN KEY (`ppk_per_ID`)
      REFERENCES `person_per` (`per_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `portal_grant_pgr` (
  `pgr_ID`               int(11)               NOT NULL AUTO_INCREMENT,
  `pgr_per_ID`           mediumint(9) unsigned NOT NULL,
  `pgr_Capability`       varchar(128)          NOT NULL,
  `pgr_ScopeType`        varchar(32)           NOT NULL DEFAULT 'none',
  `pgr_ScopeId`          int(11)               NOT NULL DEFAULT 0,
  `pgr_EndsAt`           datetime                       DEFAULT NULL,
  `pgr_Reason`           varchar(255)                   DEFAULT NULL,
  `pgr_GrantedBy_usr_ID` mediumint(9) unsigned          DEFAULT NULL,
  `pgr_GrantedAt`        datetime              NOT NULL,
  PRIMARY KEY (`pgr_ID`),
  UNIQUE KEY `pgr_person_capability_scope_uidx` (`pgr_per_ID`, `pgr_Capability`, `pgr_ScopeType`, `pgr_ScopeId`),
  KEY `pgr_capability_idx`                      (`pgr_Capability`),
  CONSTRAINT `fk_pgr_person` FOREIGN KEY (`pgr_per_ID`)
      REFERENCES `person_per` (`per_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `portal_signin_audit_psa` (
  `psa_ID`           int(11)               NOT NULL AUTO_INCREMENT,
  `psa_Time`         datetime              NOT NULL,
  `psa_per_ID`       mediumint(9) unsigned          DEFAULT NULL,
  `psa_Event`        varchar(32)           NOT NULL,
  `psa_Method`       varchar(20)                    DEFAULT NULL,
  `psa_Reason`       varchar(64)                    DEFAULT NULL,
  `psa_Actor_usr_ID` mediumint(9) unsigned          DEFAULT NULL,
  `psa_Email`        varchar(255)                   DEFAULT NULL,
  `psa_IP`           varchar(45)                    DEFAULT NULL,
  `psa_Detail`       varchar(255)                   DEFAULT NULL,
  PRIMARY KEY (`psa_ID`),
  KEY `psa_person_time_idx` (`psa_per_ID`, `psa_Time`),
  KEY `psa_time_idx`        (`psa_Time`),
  KEY `psa_email_time_idx`  (`psa_Email`(190), `psa_Time`),
  KEY `psa_ip_time_idx`     (`psa_IP`, `psa_Time`),
  CONSTRAINT `fk_psa_person` FOREIGN KEY (`psa_per_ID`)
      REFERENCES `person_per` (`per_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `login_as_person_session_lps` (
  `lps_ID`           int(11)               NOT NULL AUTO_INCREMENT,
  `lps_Actor_usr_ID` mediumint(9) unsigned NOT NULL,
  `lps_per_ID`       mediumint(9) unsigned NOT NULL,
  `lps_Started`      datetime              NOT NULL,
  `lps_Ended`        datetime                       DEFAULT NULL,
  `lps_EndReason`    varchar(16)                    DEFAULT NULL,
  PRIMARY KEY (`lps_ID`),
  KEY `lps_person_started_idx` (`lps_per_ID`, `lps_Started`),
  KEY `lps_actor_started_idx`  (`lps_Actor_usr_ID`, `lps_Started`),
  CONSTRAINT `fk_lps_person` FOREIGN KEY (`lps_per_ID`)
      REFERENCES `person_per` (`per_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `login_as_person_action_lpa` (
  `lpa_ID`     int(11)              NOT NULL AUTO_INCREMENT,
  `lpa_lps_ID` int(11)              NOT NULL,
  `lpa_Time`   datetime             NOT NULL,
  `lpa_Method` varchar(10)          NOT NULL,
  `lpa_Path`   varchar(255)         NOT NULL,
  `lpa_Status` smallint(5) unsigned          DEFAULT NULL,
  PRIMARY KEY (`lpa_ID`),
  KEY `lpa_session_time_idx` (`lpa_lps_ID`, `lpa_Time`),
  CONSTRAINT `fk_lpa_session` FOREIGN KEY (`lpa_lps_ID`)
      REFERENCES `login_as_person_session_lps` (`lps_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `role_rol` (
  `rol_ID`         int(11)      NOT NULL AUTO_INCREMENT,
  `rol_Key`        varchar(64)  NOT NULL,
  `rol_Name`       varchar(128) NOT NULL,
  `rol_Kind`       varchar(16)  NOT NULL,
  `rol_Version`    int(11)      NOT NULL DEFAULT 1,
  `rol_CopiedFrom` varchar(64)           DEFAULT NULL,
  PRIMARY KEY (`rol_ID`),
  UNIQUE KEY `rol_key_uidx` (`rol_Key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `role_grant_rgr` (
  `rgr_ID`         int(11)     NOT NULL AUTO_INCREMENT,
  `rgr_rol_ID`     int(11)     NOT NULL,
  `rgr_Permission` varchar(64) NOT NULL,
  `rgr_Scope`      varchar(32) NOT NULL DEFAULT 'all',
  PRIMARY KEY (`rgr_ID`),
  UNIQUE KEY `rgr_role_permission_scope_uidx` (`rgr_rol_ID`, `rgr_Permission`, `rgr_Scope`),
  CONSTRAINT `fk_rgr_role` FOREIGN KEY (`rgr_rol_ID`)
      REFERENCES `role_rol` (`rol_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `user_role_uro` (
  `uro_usr_ID`             mediumint(9) unsigned NOT NULL,
  `uro_rol_ID`             int(11)               NOT NULL,
  `uro_AssignedBy_usr_ID`  mediumint(9) unsigned          DEFAULT NULL,
  `uro_ApprovedBy_usr_ID`  mediumint(9) unsigned          DEFAULT NULL,
  `uro_AssignedAt`         datetime              NOT NULL,
  PRIMARY KEY (`uro_usr_ID`, `uro_rol_ID`),
  KEY `uro_rol_idx` (`uro_rol_ID`),
  CONSTRAINT `fk_uro_user` FOREIGN KEY (`uro_usr_ID`)
      REFERENCES `user_usr` (`usr_per_ID`) ON DELETE CASCADE,
  CONSTRAINT `fk_uro_role` FOREIGN KEY (`uro_rol_ID`)
      REFERENCES `role_rol` (`rol_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `role_audit_rau` (
  `rau_ID`             int(11)               NOT NULL AUTO_INCREMENT,
  `rau_Actor_usr_ID`   mediumint(9) unsigned          DEFAULT NULL,
  `rau_Subject_usr_ID` mediumint(9) unsigned          DEFAULT NULL,
  `rau_Action`         varchar(32)           NOT NULL,
  `rau_Detail`         text                           DEFAULT NULL,
  `rau_Time`           datetime              NOT NULL,
  PRIMARY KEY (`rau_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `role_rol` (`rol_Key`, `rol_Name`, `rol_Kind`)
VALUES ('places-manager', 'Manage places', 'builtin');

INSERT INTO `role_grant_rgr` (`rgr_rol_ID`, `rgr_Permission`, `rgr_Scope`)
SELECT `rol_ID`, 'places.manage', 'all' FROM `role_rol` WHERE `rol_Key` = 'places-manager';

CREATE TABLE `finance_audit_faud` (
  `faud_ID`         bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `faud_Date`       datetime            NOT NULL,
  `faud_ActorPerId` int(11)             NOT NULL,
  `faud_Action`     varchar(40)         NOT NULL,
  `faud_EntityType` varchar(20)         NOT NULL,
  `faud_EntityId`   varchar(64)         NOT NULL,
  `faud_Before`     longtext            DEFAULT NULL,
  `faud_After`      longtext            DEFAULT NULL,
  PRIMARY KEY (`faud_ID`),
  KEY `idx_faud_Entity` (`faud_EntityType`, `faud_EntityId`),
  KEY `idx_faud_Date`   (`faud_Date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- SARA: várias igrejas (sede, congregações e filiais) numa única instalação.

CREATE TABLE IF NOT EXISTS `igreja_igr` (
  `igr_ID`       int(11)             NOT NULL AUTO_INCREMENT,
  `igr_Nome`     varchar(100)        NOT NULL,
  `igr_Tipo`     varchar(20)         NOT NULL DEFAULT 'congregacao',
  `igr_Endereco` varchar(150)                 DEFAULT NULL,
  `igr_Cidade`   varchar(80)                  DEFAULT NULL,
  `igr_UF`       char(2)                      DEFAULT NULL,
  `igr_CEP`      varchar(9)                   DEFAULT NULL,
  `igr_Telefone` varchar(20)                  DEFAULT NULL,
  `igr_Email`    varchar(100)                 DEFAULT NULL,
  `igr_Ativa`    tinyint(1) unsigned NOT NULL DEFAULT 1,
  `igr_Ordem`    int(11)             NOT NULL DEFAULT 0,
  `igr_CriadaEm` datetime            NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`igr_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `igreja_igr` (`igr_ID`, `igr_Nome`, `igr_Tipo`, `igr_Ordem`)
SELECT 1,
       COALESCE(NULLIF((SELECT `cfg_value` FROM `config_cfg` WHERE `cfg_name` = 'sChurchName'), ''), 'Igreja Sede'),
       'sede', 0
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `igreja_igr`);

CREATE TABLE IF NOT EXISTS `cantina_produto_cpr` (
  `cpr_ID`        int(11)       NOT NULL AUTO_INCREMENT,
  `cpr_igr_ID`    int(11)       NOT NULL,
  `cpr_Nome`      varchar(80)   NOT NULL,
  `cpr_Categoria` varchar(40)   NOT NULL DEFAULT '',
  `cpr_Preco`     decimal(10,2) NOT NULL DEFAULT 0.00,
  `cpr_Ativo`     tinyint(1)    NOT NULL DEFAULT 1,
  PRIMARY KEY (`cpr_ID`),
  KEY `cpr_igreja_idx` (`cpr_igr_ID`),
  CONSTRAINT `fk_cpr_igreja` FOREIGN KEY (`cpr_igr_ID`) REFERENCES `igreja_igr` (`igr_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cantina_equipe_cqe` (
  `cqe_ID`          int(11)               NOT NULL AUTO_INCREMENT,
  `cqe_igr_ID`      int(11)               NOT NULL,
  `cqe_Dia`         tinyint(4)            NOT NULL,
  `cqe_Equipe`      varchar(80)           NOT NULL,
  `cqe_Responsavel` mediumint(9) unsigned          DEFAULT NULL,
  PRIMARY KEY (`cqe_ID`),
  KEY `cqe_igreja_idx` (`cqe_igr_ID`),
  CONSTRAINT `fk_cqe_igreja` FOREIGN KEY (`cqe_igr_ID`) REFERENCES `igreja_igr` (`igr_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cantina_dia_cdi` (
  `cdi_ID`           int(11)               NOT NULL AUTO_INCREMENT,
  `cdi_igr_ID`       int(11)               NOT NULL,
  `cdi_Data`         date                  NOT NULL,
  `cdi_Equipe`       varchar(80)           NOT NULL,
  `cdi_Lider`        mediumint(9) unsigned          DEFAULT NULL,
  `cdi_CaixaInicial` decimal(10,2)         NOT NULL DEFAULT 0.00,
  `cdi_AbertoEm`     timestamp             NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `cdi_AbertoPor`    mediumint(9) unsigned          DEFAULT NULL,
  `cdi_FechadoEm`    timestamp             NULL     DEFAULT NULL,
  `cdi_CaixaContado` decimal(10,2)                  DEFAULT NULL,
  PRIMARY KEY (`cdi_ID`),
  KEY `cdi_igreja_data_idx` (`cdi_igr_ID`, `cdi_Data`),
  CONSTRAINT `fk_cdi_igreja` FOREIGN KEY (`cdi_igr_ID`) REFERENCES `igreja_igr` (`igr_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cantina_dia_item_cdt` (
  `cdt_cdi_ID` int(11) NOT NULL,
  `cdt_cpr_ID` int(11) NOT NULL,
  PRIMARY KEY (`cdt_cdi_ID`, `cdt_cpr_ID`),
  KEY `cdt_produto_idx` (`cdt_cpr_ID`),
  CONSTRAINT `fk_cdt_dia`     FOREIGN KEY (`cdt_cdi_ID`) REFERENCES `cantina_dia_cdi` (`cdi_ID`) ON DELETE CASCADE,
  CONSTRAINT `fk_cdt_produto` FOREIGN KEY (`cdt_cpr_ID`) REFERENCES `cantina_produto_cpr` (`cpr_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cantina_venda_cve` (
  `cve_ID`        int(11)       NOT NULL AUTO_INCREMENT,
  `cve_igr_ID`    int(11)       NOT NULL,
  `cve_cdi_ID`    int(11)       NOT NULL,
  `cve_Numero`    int(11)       NOT NULL,
  `cve_Total`     decimal(10,2) NOT NULL DEFAULT 0.00,
  `cve_Forma`     varchar(10)   NOT NULL,
  `cve_Cliente`   varchar(80)            DEFAULT NULL,
  `cve_Pago`      tinyint(1)    NOT NULL DEFAULT 1,
  `cve_Cancelada` tinyint(1)    NOT NULL DEFAULT 0,
  `cve_Tipo`      varchar(10)   NOT NULL DEFAULT 'balcao',
  `cve_Status`    varchar(10)   NOT NULL DEFAULT 'entregue',
  `cve_Endereco`  varchar(200)           DEFAULT NULL,
  `cve_Telefone`  varchar(20)            DEFAULT NULL,
  `cve_Taxa`      decimal(10,2) NOT NULL DEFAULT 0.00,
  `cve_Obs`       varchar(200)           DEFAULT NULL,
  `cve_CriadoEm`  timestamp     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `cve_CriadoPor` mediumint(9) unsigned DEFAULT NULL,
  PRIMARY KEY (`cve_ID`),
  KEY `cve_igreja_dia_idx` (`cve_igr_ID`, `cve_cdi_ID`),
  KEY `fk_cve_dia` (`cve_cdi_ID`),
  CONSTRAINT `fk_cve_igreja` FOREIGN KEY (`cve_igr_ID`) REFERENCES `igreja_igr` (`igr_ID`),
  CONSTRAINT `fk_cve_dia` FOREIGN KEY (`cve_cdi_ID`) REFERENCES `cantina_dia_cdi` (`cdi_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cantina_venda_item_cvi` (
  `cvi_ID`         int(11)       NOT NULL AUTO_INCREMENT,
  `cvi_cve_ID`     int(11)       NOT NULL,
  `cvi_cpr_ID`     int(11)                DEFAULT NULL,
  `cvi_Nome`       varchar(80)   NOT NULL,
  `cvi_Quantidade` int(11)       NOT NULL DEFAULT 1,
  `cvi_Preco`      decimal(10,2) NOT NULL,
  PRIMARY KEY (`cvi_ID`),
  KEY `cvi_venda_idx` (`cvi_cve_ID`),
  CONSTRAINT `fk_cvi_venda` FOREIGN KEY (`cvi_cve_ID`) REFERENCES `cantina_venda_cve` (`cve_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cantina_cliente_ccl` (
  `ccl_ID`        int(11)     NOT NULL AUTO_INCREMENT,
  `ccl_igr_ID`    int(11)     NOT NULL,
  `ccl_Nome`      varchar(80) NOT NULL,
  `ccl_Telefone`  varchar(20)          DEFAULT NULL,
  `ccl_NaoCobrar` tinyint(1)  NOT NULL DEFAULT 0,
  PRIMARY KEY (`ccl_ID`),
  UNIQUE KEY `ccl_igreja_nome_uq` (`ccl_igr_ID`, `ccl_Nome`),
  CONSTRAINT `fk_ccl_igreja` FOREIGN KEY (`ccl_igr_ID`) REFERENCES `igreja_igr` (`igr_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cantina_pagamento_cpg` (
  `cpg_ID`       int(11)       NOT NULL AUTO_INCREMENT,
  `cpg_igr_ID`   int(11)       NOT NULL,
  `cpg_Cliente`  varchar(80)   NOT NULL,
  `cpg_Valor`    decimal(10,2) NOT NULL,
  `cpg_Forma`    varchar(10)   NOT NULL,
  `cpg_CriadoEm` timestamp     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `cpg_CriadoPor` mediumint(9) unsigned DEFAULT NULL,
  PRIMARY KEY (`cpg_ID`),
  KEY `cpg_igreja_cliente_idx` (`cpg_igr_ID`, `cpg_Cliente`),
  CONSTRAINT `fk_cpg_igreja` FOREIGN KEY (`cpg_igr_ID`) REFERENCES `igreja_igr` (`igr_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cantina_aviso_cav` (
  `cav_igr_ID`     int(11)      NOT NULL,
  `cav_Nome`       varchar(80)  NOT NULL DEFAULT 'Cantina',
  `cav_Pix`        varchar(120)          DEFAULT NULL,
  `cav_Fechamento` date                  DEFAULT NULL,
  `cav_Modelo`     text                  DEFAULT NULL,
  PRIMARY KEY (`cav_igr_ID`),
  CONSTRAINT `fk_cav_igreja` FOREIGN KEY (`cav_igr_ID`) REFERENCES `igreja_igr` (`igr_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rede_discipulado_rde` (
  `rde_ID`           int(11)               NOT NULL AUTO_INCREMENT,
  `rde_igr_ID`       int(11)               NOT NULL,
  `rde_Discipulo`    mediumint(9) unsigned NOT NULL,
  `rde_Discipulador` mediumint(9) unsigned NOT NULL,
  `rde_CriadoEm`     timestamp             NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`rde_ID`),
  UNIQUE KEY `rde_par_uq` (`rde_Discipulo`, `rde_Discipulador`),
  KEY `rde_discipulador_idx` (`rde_Discipulador`),
  KEY `rde_igreja_idx` (`rde_igr_ID`),
  CONSTRAINT `fk_rde_igreja`       FOREIGN KEY (`rde_igr_ID`)       REFERENCES `igreja_igr` (`igr_ID`),
  CONSTRAINT `fk_rde_discipulo`    FOREIGN KEY (`rde_Discipulo`)    REFERENCES `person_per` (`per_ID`) ON DELETE CASCADE,
  CONSTRAINT `fk_rde_discipulador` FOREIGN KEY (`rde_Discipulador`) REFERENCES `person_per` (`per_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `equipe_eqp` (
  `eqp_ID`     int(11)               NOT NULL AUTO_INCREMENT,
  `eqp_igr_ID` int(11)               NOT NULL,
  `eqp_Lider`  mediumint(9) unsigned NOT NULL,
  `eqp_Nome`   varchar(80)           NOT NULL,
  PRIMARY KEY (`eqp_ID`),
  UNIQUE KEY `eqp_lider_uq` (`eqp_Lider`),
  KEY `eqp_igreja_idx` (`eqp_igr_ID`),
  CONSTRAINT `fk_eqp_igreja` FOREIGN KEY (`eqp_igr_ID`) REFERENCES `igreja_igr` (`igr_ID`),
  CONSTRAINT `fk_eqp_lider`  FOREIGN KEY (`eqp_Lider`)  REFERENCES `person_per` (`per_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `usuario_papel_upa` (
  `upa_usr_ID` mediumint(9) unsigned NOT NULL,
  `upa_Papel`  varchar(30)           NOT NULL,
  PRIMARY KEY (`upa_usr_ID`, `upa_Papel`),
  CONSTRAINT `fk_upa_usuario` FOREIGN KEY (`upa_usr_ID`) REFERENCES `user_usr` (`usr_per_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='family_fam' AND COLUMN_NAME='fam_igr_ID')=0,
    'ALTER TABLE `family_fam` ADD COLUMN `fam_igr_ID` int(11) NOT NULL DEFAULT 1, ADD INDEX `idx_fam_igr_ID` (`fam_igr_ID`), ADD CONSTRAINT `fk_fam_igr_ID` FOREIGN KEY (`fam_igr_ID`) REFERENCES `igreja_igr` (`igr_ID`)',
    'DO 0'
);
PREPARE _s FROM @_sql;
EXECUTE _s;
DEALLOCATE PREPARE _s;

SET @_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='person_per' AND COLUMN_NAME='per_igr_ID')=0,
    'ALTER TABLE `person_per` ADD COLUMN `per_igr_ID` int(11) NOT NULL DEFAULT 1, ADD INDEX `idx_per_igr_ID` (`per_igr_ID`), ADD CONSTRAINT `fk_per_igr_ID` FOREIGN KEY (`per_igr_ID`) REFERENCES `igreja_igr` (`igr_ID`)',
    'DO 0'
);
PREPARE _s FROM @_sql;
EXECUTE _s;
DEALLOCATE PREPARE _s;

SET @_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='group_grp' AND COLUMN_NAME='grp_igr_ID')=0,
    'ALTER TABLE `group_grp` ADD COLUMN `grp_igr_ID` int(11) NOT NULL DEFAULT 1, ADD INDEX `idx_grp_igr_ID` (`grp_igr_ID`), ADD CONSTRAINT `fk_grp_igr_ID` FOREIGN KEY (`grp_igr_ID`) REFERENCES `igreja_igr` (`igr_ID`)',
    'DO 0'
);
PREPARE _s FROM @_sql;
EXECUTE _s;
DEALLOCATE PREPARE _s;

SET @_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='events_event' AND COLUMN_NAME='event_igr_id')=0,
    'ALTER TABLE `events_event` ADD COLUMN `event_igr_id` int(11) NOT NULL DEFAULT 1, ADD INDEX `idx_event_igr_id` (`event_igr_id`), ADD CONSTRAINT `fk_event_igr_id` FOREIGN KEY (`event_igr_id`) REFERENCES `igreja_igr` (`igr_ID`)',
    'DO 0'
);
PREPARE _s FROM @_sql;
EXECUTE _s;
DEALLOCATE PREPARE _s;

SET @_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='calendars' AND COLUMN_NAME='calendar_igr_id')=0,
    'ALTER TABLE `calendars` ADD COLUMN `calendar_igr_id` int(11) NOT NULL DEFAULT 1, ADD INDEX `idx_calendar_igr_id` (`calendar_igr_id`), ADD CONSTRAINT `fk_calendar_igr_id` FOREIGN KEY (`calendar_igr_id`) REFERENCES `igreja_igr` (`igr_ID`)',
    'DO 0'
);
PREPARE _s FROM @_sql;
EXECUTE _s;
DEALLOCATE PREPARE _s;

SET @_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='volunteer_ministry_vmin' AND COLUMN_NAME='vmin_igr_ID')=0,
    'ALTER TABLE `volunteer_ministry_vmin` ADD COLUMN `vmin_igr_ID` int(11) NOT NULL DEFAULT 1, ADD INDEX `idx_vmin_igr_ID` (`vmin_igr_ID`), ADD CONSTRAINT `fk_vmin_igr_ID` FOREIGN KEY (`vmin_igr_ID`) REFERENCES `igreja_igr` (`igr_ID`)',
    'DO 0'
);
PREPARE _s FROM @_sql;
EXECUTE _s;
DEALLOCATE PREPARE _s;

SET @_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='deposit_dep' AND COLUMN_NAME='dep_igr_ID')=0,
    'ALTER TABLE `deposit_dep` ADD COLUMN `dep_igr_ID` int(11) NOT NULL DEFAULT 1, ADD INDEX `idx_dep_igr_ID` (`dep_igr_ID`), ADD CONSTRAINT `fk_dep_igr_ID` FOREIGN KEY (`dep_igr_ID`) REFERENCES `igreja_igr` (`igr_ID`)',
    'DO 0'
);
PREPARE _s FROM @_sql;
EXECUTE _s;
DEALLOCATE PREPARE _s;

-- SARA 7.9.0.2: CPF e consentimento LGPD na pessoa.

SET @_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='person_per' AND COLUMN_NAME='per_CPF')=0,
    'ALTER TABLE `person_per` ADD COLUMN `per_CPF` varchar(14) NULL DEFAULT NULL, ADD INDEX `idx_per_CPF` (`per_CPF`)',
    'DO 0'
);
PREPARE _s FROM @_sql;
EXECUTE _s;
DEALLOCATE PREPARE _s;

SET @_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='person_per' AND COLUMN_NAME='per_LgpdConsentimentoEm')=0,
    'ALTER TABLE `person_per` ADD COLUMN `per_LgpdConsentimentoEm` datetime NULL DEFAULT NULL, ADD COLUMN `per_LgpdConsentimentoOrigem` varchar(20) NULL DEFAULT NULL',
    'DO 0'
);
PREPARE _s FROM @_sql;
EXECUTE _s;
DEALLOCATE PREPARE _s;

CREATE TABLE `canadian_receipt_cdr` (
  `cdr_ID`              int(11) unsigned     NOT NULL AUTO_INCREMENT,
  `cdr_Serial`          varchar(40)          NOT NULL,
  `cdr_FamID`           mediumint(9) unsigned DEFAULT NULL,
  `cdr_Year`            smallint(6)          NOT NULL,
  `cdr_Kind`            varchar(10)          NOT NULL,
  `cdr_Origin`          varchar(10)          NOT NULL,
  `cdr_Revision`        smallint(6)          NOT NULL DEFAULT 1,
  `cdr_State`           varchar(10)          NOT NULL,
  `cdr_ActiveAnnualKey` varchar(24)          DEFAULT NULL,
  `cdr_DonorName`       varchar(300)         NOT NULL,
  `cdr_Snapshot`        longtext             NOT NULL,
  `cdr_GrossCents`      bigint(20)           NOT NULL,
  `cdr_AdvantageCents`  bigint(20)           NOT NULL DEFAULT 0,
  `cdr_EligibleCents`   bigint(20)           NOT NULL,
  `cdr_IssueDate`       date                 NOT NULL,
  `cdr_Signer`          varchar(255)         NOT NULL DEFAULT '',
  `cdr_SignatureSha256` char(64)             DEFAULT NULL,
  `cdr_TemplateVersion` varchar(20)          NOT NULL,
  `cdr_ReplacesID`      int(11) unsigned     DEFAULT NULL,
  `cdr_ReplaceReason`   varchar(500)         DEFAULT NULL,
  `cdr_PreparedBy`      int(11)              NOT NULL,
  `cdr_PreparedAt`      datetime             NOT NULL,
  `cdr_IssuedBy`        int(11)              DEFAULT NULL,
  `cdr_IssuedAt`        datetime             DEFAULT NULL,
  `cdr_CancelledBy`     int(11)              DEFAULT NULL,
  `cdr_CancelledAt`     datetime             DEFAULT NULL,
  `cdr_CancelReason`    varchar(500)         DEFAULT NULL,
  `cdr_PdfRef`          varchar(120)         DEFAULT NULL,
  `cdr_PdfSha256`       char(64)             DEFAULT NULL,
  `cdr_IdempotencyKey`  char(64)             DEFAULT NULL,
  `cdr_Evidence`        varchar(1000)        DEFAULT NULL,
  PRIMARY KEY (`cdr_ID`),
  UNIQUE KEY `cdr_Serial_uidx` (`cdr_Serial`),
  UNIQUE KEY `cdr_ActiveAnnualKey_uidx` (`cdr_ActiveAnnualKey`),
  UNIQUE KEY `cdr_IdempotencyKey_uidx` (`cdr_IdempotencyKey`),
  KEY `cdr_FamYear_idx` (`cdr_FamID`, `cdr_Year`),
  KEY `cdr_Year_idx` (`cdr_Year`),
  KEY `cdr_ReplacesID_idx` (`cdr_ReplacesID`),
  CONSTRAINT `canadian_receipt_cdr_FK_family` FOREIGN KEY (`cdr_FamID`)
    REFERENCES `family_fam` (`fam_ID`) ON DELETE SET NULL,
  CONSTRAINT `canadian_receipt_cdr_FK_replaces` FOREIGN KEY (`cdr_ReplacesID`)
    REFERENCES `canadian_receipt_cdr` (`cdr_ID`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `canadian_receipt_source_cdrs` (
  `cdrs_ID`          int(11) unsigned NOT NULL AUTO_INCREMENT,
  `cdrs_cdr_ID`      int(11) unsigned NOT NULL,
  `cdrs_plg_ID`      mediumint(9)     NOT NULL,
  `cdrs_ActivePlgID` mediumint(9)     DEFAULT NULL,
  `cdrs_GroupKey`    varchar(64)      DEFAULT NULL,
  `cdrs_Date`        date             DEFAULT NULL,
  `cdrs_Cents`       bigint(20)       NOT NULL,
  PRIMARY KEY (`cdrs_ID`),
  UNIQUE KEY `cdrs_ActivePlgID_uidx` (`cdrs_ActivePlgID`),
  KEY `cdrs_cdr_ID_idx` (`cdrs_cdr_ID`),
  KEY `cdrs_plg_ID_idx` (`cdrs_plg_ID`),
  CONSTRAINT `canadian_receipt_source_cdrs_FK_receipt` FOREIGN KEY (`cdrs_cdr_ID`)
    REFERENCES `canadian_receipt_cdr` (`cdr_ID`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `canadian_receipt_event_cdre` (
  `cdre_ID`         bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `cdre_cdr_ID`     int(11) unsigned    DEFAULT NULL,
  `cdre_Year`       smallint(6)         DEFAULT NULL,
  `cdre_Date`       datetime            NOT NULL,
  `cdre_ActorPerId` int(11)             NOT NULL,
  `cdre_Action`     varchar(20)         NOT NULL,
  `cdre_Detail`     varchar(500)        DEFAULT NULL,
  PRIMARY KEY (`cdre_ID`),
  KEY `cdre_cdr_ID_idx` (`cdre_cdr_ID`),
  KEY `cdre_Date_idx` (`cdre_Date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `canadian_receipt_year_cdry` (
  `cdry_Year`         smallint(6)   NOT NULL,
  `cdry_ReconciledBy` int(11)       NOT NULL,
  `cdry_ReconciledAt` datetime      NOT NULL,
  `cdry_Note`         varchar(1000) DEFAULT NULL,
  PRIMARY KEY (`cdry_Year`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

update version_ver set ver_update_end = now();

-- SARA 7.9.0.3: cor de destaque de cada igreja.

SET @_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='igreja_igr' AND COLUMN_NAME='igr_Cor')=0,
    'ALTER TABLE `igreja_igr` ADD COLUMN `igr_Cor` varchar(20) NULL DEFAULT NULL AFTER `igr_Email`',
    'DO 0'
);
PREPARE _s FROM @_sql;
EXECUTE _s;
DEALLOCATE PREPARE _s;

-- SARA 7.9.0.4: motor de conflitos das escalas.

CREATE TABLE IF NOT EXISTS `indisponibilidade_ind` (
  `ind_ID`         int(11)               NOT NULL AUTO_INCREMENT,
  `ind_per_ID`     mediumint(9) unsigned NOT NULL,
  `ind_igr_ID`     int(11)               NOT NULL DEFAULT 1,
  `ind_Tipo`       varchar(10)           NOT NULL DEFAULT 'periodo',
  `ind_DataInicio` date                           DEFAULT NULL,
  `ind_DataFim`    date                           DEFAULT NULL,
  `ind_DiaSemana`  tinyint(1) unsigned            DEFAULT NULL,
  `ind_Ordem`      tinyint(1) unsigned            DEFAULT NULL,
  `ind_HoraInicio` time                           DEFAULT NULL,
  `ind_HoraFim`    time                           DEFAULT NULL,
  `ind_Motivo`     varchar(255)                   DEFAULT NULL,
  `ind_CriadoEm`   datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ind_CriadoPor`  mediumint(9) unsigned          DEFAULT NULL,
  PRIMARY KEY (`ind_ID`),
  KEY `ind_per_idx` (`ind_per_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `regra_conflito_rcf` (
  `rcf_ID`         int(11)             NOT NULL AUTO_INCREMENT,
  `rcf_igr_ID`     int(11)             NOT NULL DEFAULT 1,
  `rcf_vmin_ID`    int(11)                      DEFAULT NULL,
  `rcf_Regra`      varchar(30)         NOT NULL,
  `rcf_Ativa`      tinyint(1) unsigned NOT NULL DEFAULT 1,
  `rcf_Severidade` varchar(10)         NOT NULL DEFAULT 'alerta',
  `rcf_Valor`      int(11)                      DEFAULT NULL,
  PRIMARY KEY (`rcf_ID`),
  UNIQUE KEY `rcf_regra_unq` (`rcf_igr_ID`, `rcf_vmin_ID`, `rcf_Regra`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `exclusividade_ministerio_exm` (
  `exm_ID`       int(11) NOT NULL AUTO_INCREMENT,
  `exm_igr_ID`   int(11) NOT NULL DEFAULT 1,
  `exm_vmin_A`   int(11) NOT NULL,
  `exm_vmin_B`   int(11) NOT NULL,
  PRIMARY KEY (`exm_ID`),
  UNIQUE KEY `exm_par_unq` (`exm_vmin_A`, `exm_vmin_B`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `liberacao_conflito_lib` (
  `lib_ID`            int(11)               NOT NULL AUTO_INCREMENT,
  `lib_igr_ID`        int(11)               NOT NULL DEFAULT 1,
  `lib_vasg_ID`       int(11)               NOT NULL,
  `lib_Regra`         varchar(30)           NOT NULL,
  `lib_Mensagem`      varchar(255)          NOT NULL,
  `lib_Justificativa` varchar(500)          NOT NULL,
  `lib_per_ID`        mediumint(9) unsigned          DEFAULT NULL,
  `lib_Data`          datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`lib_ID`),
  KEY `lib_vasg_idx` (`lib_vasg_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- SARA 7.9.0.5: site público por igreja, com páginas montadas por blocos.

CREATE TABLE IF NOT EXISTS `site_sit` (
  `sit_ID`           int(11)             NOT NULL AUTO_INCREMENT,
  `sit_igr_ID`       int(11)             NOT NULL,
  `sit_Titulo`       varchar(150)        NOT NULL,
  `sit_Descricao`    varchar(300)                 DEFAULT NULL,
  `sit_Dominio`      varchar(190)                 DEFAULT NULL,
  `sit_Publicado`    tinyint(1) unsigned NOT NULL DEFAULT 0,
  `sit_AtualizadoEm` datetime            NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`sit_ID`),
  UNIQUE KEY `sit_igr_unq` (`sit_igr_ID`),
  UNIQUE KEY `sit_dominio_unq` (`sit_Dominio`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pagina_pag` (
  `pag_ID`            int(11)               NOT NULL AUTO_INCREMENT,
  `pag_igr_ID`        int(11)               NOT NULL,
  `pag_Slug`          varchar(100)          NOT NULL,
  `pag_Titulo`        varchar(150)          NOT NULL,
  `pag_Blocos`        mediumtext            NOT NULL,
  `pag_Status`        varchar(12)           NOT NULL DEFAULT 'rascunho',
  `pag_Inicial`       tinyint(1) unsigned   NOT NULL DEFAULT 0,
  `pag_NoMenu`        tinyint(1) unsigned   NOT NULL DEFAULT 1,
  `pag_Ordem`         int(11)               NOT NULL DEFAULT 0,
  `pag_SeoTitulo`     varchar(150)                   DEFAULT NULL,
  `pag_SeoDescricao`  varchar(300)                   DEFAULT NULL,
  `pag_CriadoEm`      datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `pag_AtualizadoEm`  datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `pag_AtualizadoPor` mediumint(9) unsigned          DEFAULT NULL,
  PRIMARY KEY (`pag_ID`),
  UNIQUE KEY `pag_slug_unq` (`pag_igr_ID`, `pag_Slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `userconfig_ucfg` (`ucfg_per_id`, `ucfg_id`, `ucfg_name`, `ucfg_value`, `ucfg_type`, `ucfg_tooltip`, `ucfg_permission`, `ucfg_cat`)
VALUES (0, 20, 'bEditarSite', '0', 'boolean', 'Permite editar o site público da igreja', 'FALSE', 'SECURITY');

-- SARA 7.9.0.6: biblioteca de mídia do site, com as imagens convertidas para WebP.

CREATE TABLE IF NOT EXISTS `midia_mid` (
  `mid_ID`        int(11)               NOT NULL AUTO_INCREMENT,
  `mid_igr_ID`    int(11)               NOT NULL,
  `mid_Arquivo`   varchar(32)           NOT NULL,
  `mid_Nome`      varchar(150)          NOT NULL,
  `mid_Alt`       varchar(150)          NOT NULL DEFAULT '',
  `mid_Largura`   int(11)               NOT NULL,
  `mid_Altura`    int(11)               NOT NULL,
  `mid_Larguras`  varchar(40)           NOT NULL,
  `mid_Bytes`     int(11)               NOT NULL DEFAULT 0,
  `mid_CriadoEm`  datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `mid_CriadoPor` mediumint(9) unsigned          DEFAULT NULL,
  PRIMARY KEY (`mid_ID`),
  UNIQUE KEY `mid_arquivo_unq` (`mid_Arquivo`),
  KEY `mid_igr_idx` (`mid_igr_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- SARA 7.9.0.7: menu editável, redes sociais, logo e aparência do site.

SET @_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='site_sit' AND COLUMN_NAME='sit_Menu')=0,
    'ALTER TABLE `site_sit` ADD COLUMN `sit_Menu` text NULL DEFAULT NULL, ADD COLUMN `sit_Redes` text NULL DEFAULT NULL, ADD COLUMN `sit_Logo` varchar(500) NULL DEFAULT NULL, ADD COLUMN `sit_Tema` varchar(20) NOT NULL DEFAULT ''contemporaneo'', ADD COLUMN `sit_Cor` varchar(20) NULL DEFAULT NULL',
    'DO 0'
);
PREPARE _s FROM @_sql;
EXECUTE _s;
DEALLOCATE PREPARE _s;

-- SARA 7.9.0.8: posts do blog na mesma tabela das páginas, com endereço próprio em /blog.

SET @_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='pagina_pag' AND COLUMN_NAME='pag_Tipo')=0,
    'ALTER TABLE `pagina_pag` ADD COLUMN `pag_Tipo` varchar(10) NOT NULL DEFAULT ''pagina'' AFTER `pag_igr_ID`, ADD COLUMN `pag_Resumo` varchar(300) NULL DEFAULT NULL, ADD COLUMN `pag_Capa` varchar(500) NULL DEFAULT NULL, ADD COLUMN `pag_PublicadoEm` datetime NULL DEFAULT NULL, DROP INDEX `pag_slug_unq`, ADD UNIQUE INDEX `pag_slug_unq` (`pag_igr_ID`, `pag_Tipo`, `pag_Slug`), ADD INDEX `pag_blog_idx` (`pag_igr_ID`, `pag_Tipo`, `pag_Status`, `pag_PublicadoEm`)',
    'DO 0'
);
PREPARE _s FROM @_sql;
EXECUTE _s;
DEALLOCATE PREPARE _s;

-- SARA 7.9.0.9: pregações no site e link da transmissão ao vivo.

CREATE TABLE IF NOT EXISTS `sermao_ser` (
  `ser_ID`            int(11)               NOT NULL AUTO_INCREMENT,
  `ser_igr_ID`        int(11)               NOT NULL,
  `ser_Slug`          varchar(100)          NOT NULL,
  `ser_Titulo`        varchar(150)          NOT NULL,
  `ser_Data`          date                  NOT NULL,
  `ser_Pregador`      varchar(120)                   DEFAULT NULL,
  `ser_Serie`         varchar(120)                   DEFAULT NULL,
  `ser_Passagem`      varchar(120)                   DEFAULT NULL,
  `ser_Video`         varchar(500)                   DEFAULT NULL,
  `ser_Audio`         varchar(500)                   DEFAULT NULL,
  `ser_Resumo`        text                           DEFAULT NULL,
  `ser_Capa`          varchar(500)                   DEFAULT NULL,
  `ser_Status`        varchar(12)           NOT NULL DEFAULT 'rascunho',
  `ser_CriadoEm`      datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ser_AtualizadoEm`  datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ser_AtualizadoPor` mediumint(9) unsigned          DEFAULT NULL,
  PRIMARY KEY (`ser_ID`),
  UNIQUE KEY `ser_slug_unq` (`ser_igr_ID`, `ser_Slug`),
  KEY `ser_lista_idx` (`ser_igr_ID`, `ser_Status`, `ser_Data`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='site_sit' AND COLUMN_NAME='sit_AoVivo')=0,
    'ALTER TABLE `site_sit` ADD COLUMN `sit_AoVivo` varchar(500) NULL DEFAULT NULL',
    'DO 0'
);
PREPARE _s FROM @_sql;
EXECUTE _s;
DEALLOCATE PREPARE _s;

-- SARA 7.9.0.10: mensagens dos formulários do site (visitante, oração, contato, ministério).

CREATE TABLE IF NOT EXISTS `site_resposta_sre` (
  `sre_ID`              int(11)               NOT NULL AUTO_INCREMENT,
  `sre_igr_ID`          int(11)               NOT NULL,
  `sre_Tipo`            varchar(20)           NOT NULL,
  `sre_Nome`            varchar(120)                   DEFAULT NULL,
  `sre_Email`           varchar(150)                   DEFAULT NULL,
  `sre_Telefone`        varchar(30)                    DEFAULT NULL,
  `sre_Mensagem`        text                           DEFAULT NULL,
  `sre_Dados`           text                           DEFAULT NULL,
  `sre_Pagina`          varchar(200)                   DEFAULT NULL,
  `sre_Status`          varchar(12)           NOT NULL DEFAULT 'nova',
  `sre_per_ID`          mediumint(9) unsigned          DEFAULT NULL,
  `sre_ConsentimentoEm` datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `sre_CriadoEm`        datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `sre_AtendidoEm`      datetime                       DEFAULT NULL,
  `sre_AtendidoPor`     mediumint(9) unsigned          DEFAULT NULL,
  PRIMARY KEY (`sre_ID`),
  KEY `sre_lista_idx` (`sre_igr_ID`, `sre_Status`, `sre_CriadoEm`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- SARA 7.9.0.11: histórico de versões das páginas e posts do site.

CREATE TABLE IF NOT EXISTS `pagina_versao_pve` (
  `pve_ID`        int(11)               NOT NULL AUTO_INCREMENT,
  `pve_pag_ID`    int(11)               NOT NULL,
  `pve_igr_ID`    int(11)               NOT NULL,
  `pve_Conteudo`  mediumtext            NOT NULL,
  `pve_Hash`      char(40)              NOT NULL,
  `pve_CriadoEm`  datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `pve_CriadoPor` mediumint(9) unsigned          DEFAULT NULL,
  PRIMARY KEY (`pve_ID`),
  KEY `pve_pagina_idx` (`pve_pag_ID`, `pve_CriadoEm`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `filtro_pessoa_fpe` (
  `fpe_ID`           int(11)               NOT NULL AUTO_INCREMENT,
  `fpe_igr_ID`       int(11)               NOT NULL,
  `fpe_Nome`         varchar(100)          NOT NULL,
  `fpe_Criterios`    text                  NOT NULL,
  `fpe_CriadoPor`    mediumint(9) unsigned          DEFAULT NULL,
  `fpe_CriadoEm`     datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fpe_AtualizadoEm` datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`fpe_ID`),
  KEY `fpe_igreja_idx` (`fpe_igr_ID`, `fpe_Nome`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `push_inscricao_pin` (
  `pin_ID`             int(11)               NOT NULL AUTO_INCREMENT,
  `pin_igr_ID`         int(11)               NOT NULL,
  `pin_per_ID`         mediumint(9) unsigned NOT NULL,
  `pin_Endpoint`       varchar(1000)         NOT NULL,
  `pin_EndpointHash`   char(64)              NOT NULL,
  `pin_P256dh`         varchar(150)          NOT NULL,
  `pin_Auth`           varchar(50)           NOT NULL,
  `pin_Aparelho`       varchar(80)           NOT NULL DEFAULT '',
  `pin_CriadoEm`       datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `pin_UltimoEnvioEm`  datetime                       DEFAULT NULL,
  PRIMARY KEY (`pin_ID`),
  UNIQUE KEY `pin_endpoint_unq` (`pin_EndpointHash`),
  KEY `pin_pessoa_idx` (`pin_per_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `whatsapp_contato_wct` (
  `wct_ID`             int(11)               NOT NULL AUTO_INCREMENT,
  `wct_igr_ID`         int(11)               NOT NULL,
  `wct_per_ID`         mediumint(9) unsigned NOT NULL,
  `wct_Telefone`       varchar(20)           NOT NULL,
  `wct_AceitoEm`       datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `wct_UltimoEnvioEm`  datetime                       DEFAULT NULL,
  PRIMARY KEY (`wct_ID`),
  UNIQUE KEY `wct_pessoa_unq` (`wct_per_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `whatsapp_fila_whf` (
  `whf_ID`             int(11)               NOT NULL AUTO_INCREMENT,
  `whf_igr_ID`         int(11)               NOT NULL,
  `whf_per_ID`         mediumint(9) unsigned          DEFAULT NULL,
  `whf_Telefone`       varchar(20)           NOT NULL,
  `whf_Tipo`           enum('texto','modelo') NOT NULL,
  `whf_Conteudo`       text                  NOT NULL,
  `whf_Origem`         varchar(60)           NOT NULL DEFAULT '',
  `whf_Situacao`       enum('pendente','enviando','enviada','falhou') NOT NULL DEFAULT 'pendente',
  `whf_Tentativas`     tinyint(4)            NOT NULL DEFAULT 0,
  `whf_Erro`           varchar(255)          NOT NULL DEFAULT '',
  `whf_MensagemId`     varchar(128)                   DEFAULT NULL,
  `whf_CriadaEm`       datetime              NOT NULL,
  `whf_TentarApos`     datetime              NOT NULL,
  `whf_EnviadaEm`      datetime                       DEFAULT NULL,
  PRIMARY KEY (`whf_ID`),
  KEY `whf_proximas` (`whf_Situacao`, `whf_TentarApos`),
  KEY `whf_pessoa` (`whf_per_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `consolidacao_csl` (
  `csl_ID`             int(11)               NOT NULL AUTO_INCREMENT,
  `csl_igr_ID`         int(11)               NOT NULL,
  `csl_per_ID`         mediumint(9) unsigned NOT NULL,
  `csl_Etapa`          varchar(20)           NOT NULL DEFAULT 'visitante',
  `csl_Responsavel`    mediumint(9) unsigned          DEFAULT NULL,
  `csl_ProximoContato` date                           DEFAULT NULL,
  `csl_Origem`         varchar(20)           NOT NULL DEFAULT 'manual',
  `csl_sre_ID`         int(11)                        DEFAULT NULL,
  `csl_Encerrado`      tinyint(1)            NOT NULL DEFAULT 0,
  `csl_Motivo`         varchar(200)                   DEFAULT NULL,
  `csl_CriadoEm`       datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `csl_AtualizadoEm`   datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`csl_ID`),
  KEY `csl_quadro_idx` (`csl_igr_ID`, `csl_Encerrado`, `csl_Etapa`),
  KEY `csl_pessoa_idx` (`csl_per_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `consolidacao_contato_cct` (
  `cct_ID`             int(11)               NOT NULL AUTO_INCREMENT,
  `cct_csl_ID`         int(11)               NOT NULL,
  `cct_Tipo`           varchar(20)           NOT NULL,
  `cct_Nota`           text                           DEFAULT NULL,
  `cct_Autor`          mediumint(9) unsigned          DEFAULT NULL,
  `cct_Em`             datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`cct_ID`),
  KEY `cct_acompanhamento_idx` (`cct_csl_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `celula_cel` (
  `cel_ID`          int(11)               NOT NULL AUTO_INCREMENT,
  `cel_igr_ID`      int(11)               NOT NULL,
  `cel_Nome`        varchar(80)           NOT NULL,
  `cel_Lider`       mediumint(9) unsigned          DEFAULT NULL,
  `cel_Anfitriao`   mediumint(9) unsigned          DEFAULT NULL,
  `cel_DiaDaSemana` tinyint(4)            NOT NULL DEFAULT 3,
  `cel_Horario`     varchar(5)            NOT NULL DEFAULT '20:00',
  `cel_Endereco`    varchar(200)                   DEFAULT NULL,
  `cel_Bairro`      varchar(80)                    DEFAULT NULL,
  `cel_Cidade`      varchar(80)                    DEFAULT NULL,
  `cel_Latitude`    double                         DEFAULT NULL,
  `cel_Longitude`   double                         DEFAULT NULL,
  `cel_Mae`         int(11)                        DEFAULT NULL,
  `cel_Ativa`       tinyint(1)            NOT NULL DEFAULT 1,
  `cel_NoSite`      tinyint(1)            NOT NULL DEFAULT 0,
  `cel_CriadaEm`    datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`cel_ID`),
  KEY `cel_igreja_idx` (`cel_igr_ID`, `cel_Ativa`),
  KEY `cel_lider_idx` (`cel_Lider`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `celula_membro_cmb` (
  `cmb_ID`     int(11)               NOT NULL AUTO_INCREMENT,
  `cmb_cel_ID` int(11)               NOT NULL,
  `cmb_per_ID` mediumint(9) unsigned NOT NULL,
  `cmb_Desde`  date                  NOT NULL,
  PRIMARY KEY (`cmb_ID`),
  UNIQUE KEY `cmb_celula_pessoa` (`cmb_cel_ID`, `cmb_per_ID`),
  KEY `cmb_pessoa_idx` (`cmb_per_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `celula_relatorio_crl` (
  `crl_ID`         int(11)               NOT NULL AUTO_INCREMENT,
  `crl_cel_ID`     int(11)               NOT NULL,
  `crl_Data`       date                  NOT NULL,
  `crl_Realizada`  tinyint(1)            NOT NULL DEFAULT 1,
  `crl_Presentes`  smallint(6)           NOT NULL DEFAULT 0,
  `crl_Visitantes` smallint(6)           NOT NULL DEFAULT 0,
  `crl_Observacao` text                           DEFAULT NULL,
  `crl_Autor`      mediumint(9) unsigned          DEFAULT NULL,
  `crl_CriadoEm`   datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`crl_ID`),
  UNIQUE KEY `crl_celula_data` (`crl_cel_ID`, `crl_Data`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `celula_presenca_cpr` (
  `cpr_ID`     int(11)               NOT NULL AUTO_INCREMENT,
  `cpr_crl_ID` int(11)               NOT NULL,
  `cpr_per_ID` mediumint(9) unsigned NOT NULL,
  PRIMARY KEY (`cpr_ID`),
  UNIQUE KEY `cpr_relatorio_pessoa` (`cpr_crl_ID`, `cpr_per_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `meio_pagamento_mpg` (
  `mpg_ID`           int(11)      NOT NULL AUTO_INCREMENT,
  `mpg_igr_ID`       int(11)      NOT NULL,
  `mpg_Provedor`     varchar(20)  NOT NULL DEFAULT 'manual',
  `mpg_Ativo`        tinyint(1)   NOT NULL DEFAULT 0,
  `mpg_PixChave`     varchar(77)           DEFAULT NULL,
  `mpg_PixNome`      varchar(25)           DEFAULT NULL,
  `mpg_PixCidade`    varchar(15)           DEFAULT NULL,
  `mpg_MpToken`      varchar(255)          DEFAULT NULL,
  `mpg_MpSegredo`    varchar(255)          DEFAULT NULL,
  `mpg_InfiniteTag`  varchar(80)           DEFAULT NULL,
  `mpg_Fundos`       varchar(255)          DEFAULT NULL,
  `mpg_Agradecimento` text                 DEFAULT NULL,
  `mpg_AtualizadoEm` datetime     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`mpg_ID`),
  UNIQUE KEY `mpg_igreja` (`mpg_igr_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `contribuicao_ctb` (
  `ctb_ID`          int(11)               NOT NULL AUTO_INCREMENT,
  `ctb_igr_ID`      int(11)               NOT NULL,
  `ctb_Codigo`      char(25)              NOT NULL,
  `ctb_per_ID`      mediumint(9) unsigned          DEFAULT NULL,
  `ctb_Nome`        varchar(120)          NOT NULL,
  `ctb_Email`       varchar(150)                   DEFAULT NULL,
  `ctb_Telefone`    varchar(30)                    DEFAULT NULL,
  `ctb_fun_ID`      tinyint(3)            NOT NULL,
  `ctb_Valor`       decimal(10,2)         NOT NULL,
  `ctb_Provedor`    varchar(20)           NOT NULL,
  `ctb_Origem`      varchar(10)           NOT NULL DEFAULT 'site',
  `ctb_Status`      varchar(12)           NOT NULL DEFAULT 'pendente',
  `ctb_Forma`       varchar(10)                    DEFAULT NULL,
  `ctb_ExternoId`   varchar(64)                    DEFAULT NULL,
  `ctb_Transacao`   varchar(64)                    DEFAULT NULL,
  `ctb_PixCopiaCola` text                          DEFAULT NULL,
  `ctb_Link`        varchar(500)                   DEFAULT NULL,
  `ctb_Comprovante` varchar(500)                   DEFAULT NULL,
  `ctb_CriadaEm`    datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ctb_ExpiraEm`    datetime                       DEFAULT NULL,
  `ctb_ConferidaEm` datetime                       DEFAULT NULL,
  `ctb_PagaEm`      datetime                       DEFAULT NULL,
  `ctb_ConfirmadaPor` mediumint(9) unsigned        DEFAULT NULL,
  `ctb_GrupoLancamento` varchar(64)                DEFAULT NULL,
  `ctb_ReciboEm`    datetime                       DEFAULT NULL,
  PRIMARY KEY (`ctb_ID`),
  UNIQUE KEY `ctb_codigo` (`ctb_Codigo`),
  KEY `ctb_igreja_idx` (`ctb_igr_ID`, `ctb_Status`, `ctb_CriadaEm`),
  KEY `ctb_externo_idx` (`ctb_Provedor`, `ctb_ExternoId`),
  KEY `ctb_pessoa_idx` (`ctb_per_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `inscricao_evento_iev` (
  `iev_ID`          int(11)       NOT NULL AUTO_INCREMENT,
  `iev_igr_ID`      int(11)       NOT NULL,
  `iev_event_ID`    int(11)       NOT NULL,
  `iev_Aberta`      tinyint(1)    NOT NULL DEFAULT 0,
  `iev_Vagas`       int(11)                DEFAULT NULL,
  `iev_EncerraEm`   datetime               DEFAULT NULL,
  `iev_fun_ID`      tinyint(3)             DEFAULT NULL,
  `iev_Descricao`   text                   DEFAULT NULL,
  `iev_Instrucoes`  text                   DEFAULT NULL,
  `iev_AtualizadoEm` datetime     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`iev_ID`),
  UNIQUE KEY `iev_evento` (`iev_event_ID`),
  KEY `iev_igreja` (`iev_igr_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `inscricao_lote_ilt` (
  `ilt_ID`      int(11)        NOT NULL AUTO_INCREMENT,
  `ilt_iev_ID`  int(11)        NOT NULL,
  `ilt_Nome`    varchar(80)    NOT NULL,
  `ilt_Valor`   decimal(10,2)  NOT NULL DEFAULT 0.00,
  `ilt_Vagas`   int(11)                 DEFAULT NULL,
  `ilt_Ate`     datetime                DEFAULT NULL,
  `ilt_Ordem`   int(11)        NOT NULL DEFAULT 0,
  `ilt_Ativo`   tinyint(1)     NOT NULL DEFAULT 1,
  PRIMARY KEY (`ilt_ID`),
  KEY `ilt_inscricao` (`ilt_iev_ID`, `ilt_Ordem`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `inscricao_cupom_icp` (
  `icp_ID`        int(11)        NOT NULL AUTO_INCREMENT,
  `icp_iev_ID`    int(11)        NOT NULL,
  `icp_Codigo`    varchar(30)    NOT NULL,
  `icp_Tipo`      varchar(10)    NOT NULL DEFAULT 'percentual',
  `icp_Desconto`  decimal(10,2)  NOT NULL DEFAULT 0.00,
  `icp_Limite`    int(11)                 DEFAULT NULL,
  `icp_Ativo`     tinyint(1)     NOT NULL DEFAULT 1,
  PRIMARY KEY (`icp_ID`),
  UNIQUE KEY `icp_codigo` (`icp_iev_ID`, `icp_Codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `inscricao_ins` (
  `ins_ID`           int(11)               NOT NULL AUTO_INCREMENT,
  `ins_igr_ID`       int(11)               NOT NULL,
  `ins_iev_ID`       int(11)               NOT NULL,
  `ins_ilt_ID`       int(11)               NOT NULL,
  `ins_icp_ID`       int(11)                        DEFAULT NULL,
  `ins_Codigo`       char(25)              NOT NULL,
  `ins_per_ID`       mediumint(9) unsigned          DEFAULT NULL,
  `ins_Nome`         varchar(120)          NOT NULL,
  `ins_Email`        varchar(150)                   DEFAULT NULL,
  `ins_Telefone`     varchar(30)                    DEFAULT NULL,
  `ins_Valor`        decimal(10,2)         NOT NULL DEFAULT 0.00,
  `ins_Desconto`     decimal(10,2)         NOT NULL DEFAULT 0.00,
  `ins_Status`       varchar(12)           NOT NULL DEFAULT 'pendente',
  `ins_ctb_ID`       int(11)                        DEFAULT NULL,
  `ins_CriadaEm`     datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ins_ConfirmadaEm` datetime                       DEFAULT NULL,
  `ins_IngressoEm`   datetime                       DEFAULT NULL,
  `ins_CheckinEm`    datetime                       DEFAULT NULL,
  `ins_CheckinPor`   int(11)                        DEFAULT NULL,
  PRIMARY KEY (`ins_ID`),
  UNIQUE KEY `ins_codigo` (`ins_Codigo`),
  KEY `ins_inscricao` (`ins_iev_ID`, `ins_Status`),
  KEY `ins_lote` (`ins_ilt_ID`),
  KEY `ins_contribuicao` (`ins_ctb_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `crianca_ficha_cfi` (
  `cfi_ID`            int(11)       NOT NULL AUTO_INCREMENT,
  `cfi_igr_ID`        int(11)       NOT NULL,
  `cfi_per_ID`        mediumint(9) unsigned NOT NULL,
  `cfi_Alergias`      varchar(500)           DEFAULT NULL,
  `cfi_Cuidados`      text                   DEFAULT NULL,
  `cfi_Autorizados`   text                   DEFAULT NULL,
  `cfi_AtualizadoEm`  datetime      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `cfi_AtualizadoPor` int(11)                DEFAULT NULL,
  PRIMARY KEY (`cfi_ID`),
  UNIQUE KEY `cfi_pessoa` (`cfi_per_ID`),
  KEY `cfi_igreja` (`cfi_igr_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `checkin_infantil_cki` (
  `cki_ID`          int(11)       NOT NULL AUTO_INCREMENT,
  `cki_igr_ID`      int(11)       NOT NULL,
  `cki_event_ID`    int(11)       NOT NULL,
  `cki_per_ID`      mediumint(9) unsigned  DEFAULT NULL,
  `cki_Nome`        varchar(100)  NOT NULL,
  `cki_grp_ID`      mediumint(8) unsigned  DEFAULT NULL,
  `cki_Sala`        varchar(100)  NOT NULL DEFAULT '',
  `cki_Codigo`      char(4)       NOT NULL,
  `cki_Responsavel` varchar(100)  NOT NULL,
  `cki_Telefone`    varchar(30)   NOT NULL DEFAULT '',
  `cki_Alergias`    varchar(500)           DEFAULT NULL,
  `cki_Cuidados`    varchar(500)           DEFAULT NULL,
  `cki_EntradaEm`   datetime      NOT NULL,
  `cki_EntradaPor`  int(11)                DEFAULT NULL,
  `cki_SaidaEm`     datetime               DEFAULT NULL,
  `cki_SaidaPor`    int(11)                DEFAULT NULL,
  `cki_RetiradoPor` varchar(100)           DEFAULT NULL,
  PRIMARY KEY (`cki_ID`),
  KEY `cki_codigo` (`cki_event_ID`, `cki_Codigo`),
  KEY `cki_pessoa` (`cki_event_ID`, `cki_per_ID`),
  KEY `cki_igreja` (`cki_igr_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `louvor_musica_lmu` (
  `lmu_ID`          int(11)       NOT NULL AUTO_INCREMENT,
  `lmu_igr_ID`      int(11)       NOT NULL,
  `lmu_Titulo`      varchar(150)  NOT NULL,
  `lmu_Artista`     varchar(100)  NOT NULL DEFAULT '',
  `lmu_Tom`         varchar(4)    NOT NULL DEFAULT '',
  `lmu_Bpm`         smallint(6)            DEFAULT NULL,
  `lmu_Cifra`       mediumtext             DEFAULT NULL,
  `lmu_Link`        varchar(255)  NOT NULL DEFAULT '',
  `lmu_Tags`        varchar(255)  NOT NULL DEFAULT '',
  `lmu_Ativa`       tinyint(1)    NOT NULL DEFAULT 1,
  `lmu_CriadaEm`    datetime      NOT NULL,
  `lmu_AtualizadaEm` datetime     NOT NULL,
  PRIMARY KEY (`lmu_ID`),
  KEY `lmu_igreja` (`lmu_igr_ID`, `lmu_Ativa`, `lmu_Titulo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `louvor_tom_ltm` (
  `ltm_ID`      int(11)       NOT NULL AUTO_INCREMENT,
  `ltm_lmu_ID`  int(11)       NOT NULL,
  `ltm_per_ID`  mediumint(9) unsigned NOT NULL,
  `ltm_Tom`     varchar(4)    NOT NULL,
  PRIMARY KEY (`ltm_ID`),
  UNIQUE KEY `ltm_musica_pessoa` (`ltm_lmu_ID`, `ltm_per_ID`),
  KEY `ltm_pessoa` (`ltm_per_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `louvor_lista_lls` (
  `lls_ID`          int(11)       NOT NULL AUTO_INCREMENT,
  `lls_igr_ID`      int(11)       NOT NULL,
  `lls_event_ID`    int(11)       NOT NULL,
  `lls_Observacoes` text                   DEFAULT NULL,
  `lls_AtualizadaEm` datetime     NOT NULL,
  `lls_AtualizadaPor` int(11)              DEFAULT NULL,
  PRIMARY KEY (`lls_ID`),
  UNIQUE KEY `lls_evento` (`lls_event_ID`),
  KEY `lls_igreja` (`lls_igr_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `louvor_lista_item_lli` (
  `lli_ID`         int(11)       NOT NULL AUTO_INCREMENT,
  `lli_lls_ID`     int(11)       NOT NULL,
  `lli_lmu_ID`     int(11)       NOT NULL,
  `lli_Ordem`      int(11)       NOT NULL DEFAULT 0,
  `lli_Tom`        varchar(4)    NOT NULL DEFAULT '',
  `lli_per_ID`     mediumint(9) unsigned  DEFAULT NULL,
  `lli_Observacao` varchar(255)  NOT NULL DEFAULT '',
  PRIMARY KEY (`lli_ID`),
  KEY `lli_lista` (`lli_lls_ID`, `lli_Ordem`),
  KEY `lli_musica` (`lli_lmu_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `questionario_qst` (
  `qst_ID`             int(11)               NOT NULL AUTO_INCREMENT,
  `qst_igr_ID`         int(11)               NOT NULL,
  `qst_Titulo`         varchar(150)          NOT NULL,
  `qst_Slug`           varchar(80)           NOT NULL,
  `qst_Descricao`      text                           DEFAULT NULL,
  `qst_Perguntas`      mediumtext            NOT NULL,
  `qst_Status`         varchar(12)           NOT NULL DEFAULT 'rascunho',
  `qst_Identificacao`  varchar(12)           NOT NULL DEFAULT 'opcional',
  `qst_Agradecimento`  varchar(500)                   DEFAULT NULL,
  `qst_EncerraEm`      datetime                       DEFAULT NULL,
  `qst_CriadoPor`      mediumint(9) unsigned          DEFAULT NULL,
  `qst_CriadoEm`       datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `qst_AtualizadoEm`   datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`qst_ID`),
  UNIQUE KEY `qst_slug_unq` (`qst_igr_ID`, `qst_Slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `questionario_resposta_qre` (
  `qre_ID`             int(11)               NOT NULL AUTO_INCREMENT,
  `qre_qst_ID`         int(11)               NOT NULL,
  `qre_igr_ID`         int(11)               NOT NULL,
  `qre_Respostas`      mediumtext            NOT NULL,
  `qre_Nome`           varchar(120)                   DEFAULT NULL,
  `qre_Email`          varchar(150)                   DEFAULT NULL,
  `qre_Telefone`       varchar(30)                    DEFAULT NULL,
  `qre_per_ID`         mediumint(9) unsigned          DEFAULT NULL,
  `qre_ConsentimentoEm` datetime                      DEFAULT NULL,
  `qre_CriadoEm`       datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`qre_ID`),
  KEY `qre_questionario_idx` (`qre_qst_ID`, `qre_CriadoEm`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `userconfig_ucfg` (`ucfg_per_id`, `ucfg_id`, `ucfg_name`, `ucfg_value`, `ucfg_type`, `ucfg_tooltip`, `ucfg_permission`, `ucfg_cat`)
VALUES (0, 21, 'bPesquisas', '0', 'boolean', 'Permite criar questionários e ver as respostas', 'FALSE', 'SECURITY');

-- SARA 7.9.0.23: salas e patrimônio
CREATE TABLE IF NOT EXISTS `recurso_rec` (
  `rec_ID`             int(11)        NOT NULL AUTO_INCREMENT,
  `rec_igr_ID`         int(11)        NOT NULL,
  `rec_Tipo`           enum('sala','equipamento') NOT NULL,
  `rec_Nome`           varchar(100)   NOT NULL,
  `rec_Descricao`      varchar(255)   NOT NULL DEFAULT '',
  `rec_Categoria`      varchar(60)    NOT NULL DEFAULT '',
  `rec_Local`          varchar(100)   NOT NULL DEFAULT '',
  `rec_Capacidade`     smallint(6)             DEFAULT NULL,
  `rec_Patrimonio`     varchar(40)    NOT NULL DEFAULT '',
  `rec_Estado`         enum('bom','regular','ruim') NOT NULL DEFAULT 'bom',
  `rec_DataAquisicao`  date                    DEFAULT NULL,
  `rec_Valor`          decimal(10,2)           DEFAULT NULL,
  `rec_Reservavel`     tinyint(1)     NOT NULL DEFAULT 1,
  `rec_Emprestavel`    tinyint(1)     NOT NULL DEFAULT 0,
  `rec_Folga`          smallint(6)    NOT NULL DEFAULT 0,
  `rec_Ativo`          tinyint(1)     NOT NULL DEFAULT 1,
  `rec_CriadoEm`       datetime       NOT NULL,
  `rec_AtualizadoEm`   datetime       NOT NULL,
  PRIMARY KEY (`rec_ID`),
  KEY `rec_igreja` (`rec_igr_ID`, `rec_Ativo`, `rec_Tipo`, `rec_Nome`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `reserva_rsv` (
  `rsv_ID`             int(11)        NOT NULL AUTO_INCREMENT,
  `rsv_igr_ID`         int(11)        NOT NULL,
  `rsv_rec_ID`         int(11)        NOT NULL,
  `rsv_Titulo`         varchar(150)   NOT NULL,
  `rsv_Inicio`         datetime       NOT NULL,
  `rsv_Fim`            datetime       NOT NULL,
  `rsv_event_ID`       int(11)                 DEFAULT NULL,
  `rsv_per_ID`         mediumint(9) unsigned   DEFAULT NULL,
  `rsv_Pessoas`        smallint(6)             DEFAULT NULL,
  `rsv_Observacao`     varchar(255)   NOT NULL DEFAULT '',
  `rsv_Status`         enum('confirmada','cancelada') NOT NULL DEFAULT 'confirmada',
  `rsv_Justificativa`  varchar(255)            DEFAULT NULL,
  `rsv_LiberadaPor`    int(11)                 DEFAULT NULL,
  `rsv_CriadaEm`       datetime       NOT NULL,
  `rsv_CriadaPor`      int(11)                 DEFAULT NULL,
  `rsv_CanceladaEm`    datetime                DEFAULT NULL,
  `rsv_CanceladaPor`   int(11)                 DEFAULT NULL,
  PRIMARY KEY (`rsv_ID`),
  KEY `rsv_recurso` (`rsv_rec_ID`, `rsv_Status`, `rsv_Inicio`),
  KEY `rsv_igreja` (`rsv_igr_ID`, `rsv_Inicio`),
  KEY `rsv_evento` (`rsv_event_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `emprestimo_emp` (
  `emp_ID`             int(11)        NOT NULL AUTO_INCREMENT,
  `emp_igr_ID`         int(11)        NOT NULL,
  `emp_rec_ID`         int(11)        NOT NULL,
  `emp_per_ID`         mediumint(9) unsigned   DEFAULT NULL,
  `emp_Nome`           varchar(100)   NOT NULL,
  `emp_Telefone`       varchar(30)    NOT NULL DEFAULT '',
  `emp_Saida`          datetime       NOT NULL,
  `emp_PrevistoPara`   datetime       NOT NULL,
  `emp_DevolvidoEm`    datetime                DEFAULT NULL,
  `emp_Observacao`     varchar(255)   NOT NULL DEFAULT '',
  `emp_RegistradoPor`  int(11)                 DEFAULT NULL,
  `emp_RecebidoPor`    int(11)                 DEFAULT NULL,
  PRIMARY KEY (`emp_ID`),
  KEY `emp_recurso` (`emp_rec_ID`, `emp_DevolvidoEm`),
  KEY `emp_igreja` (`emp_igr_ID`, `emp_DevolvidoEm`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `manutencao_man` (
  `man_ID`             int(11)        NOT NULL AUTO_INCREMENT,
  `man_igr_ID`         int(11)        NOT NULL,
  `man_rec_ID`         int(11)        NOT NULL,
  `man_Inicio`         date           NOT NULL,
  `man_Fim`            date                    DEFAULT NULL,
  `man_Descricao`      varchar(255)   NOT NULL,
  `man_Fornecedor`     varchar(100)   NOT NULL DEFAULT '',
  `man_Custo`          decimal(10,2)           DEFAULT NULL,
  `man_RegistradoPor`  int(11)                 DEFAULT NULL,
  PRIMARY KEY (`man_ID`),
  KEY `man_recurso` (`man_rec_ID`, `man_Inicio`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `trilha_tri` (
  `tri_ID`             int(11)        NOT NULL AUTO_INCREMENT,
  `tri_igr_ID`         int(11)        NOT NULL,
  `tri_Nome`           varchar(100)   NOT NULL,
  `tri_Descricao`      varchar(500)   NOT NULL DEFAULT '',
  `tri_Certificado`    tinyint(1)     NOT NULL DEFAULT 1,
  `tri_TextoCertificado` varchar(300) NOT NULL DEFAULT '',
  `tri_Ativa`          tinyint(1)     NOT NULL DEFAULT 1,
  `tri_CriadaEm`       datetime       NOT NULL,
  `tri_AtualizadaEm`   datetime       NOT NULL,
  PRIMARY KEY (`tri_ID`),
  KEY `tri_igreja` (`tri_igr_ID`, `tri_Ativa`, `tri_Nome`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `etapa_eta` (
  `eta_ID`             int(11)        NOT NULL AUTO_INCREMENT,
  `eta_tri_ID`         int(11)        NOT NULL,
  `eta_Ordem`          smallint(6)    NOT NULL DEFAULT 0,
  `eta_Nome`           varchar(100)   NOT NULL,
  `eta_Descricao`      varchar(500)   NOT NULL DEFAULT '',
  `eta_Ativa`          tinyint(1)     NOT NULL DEFAULT 1,
  PRIMARY KEY (`eta_ID`),
  KEY `eta_trilha` (`eta_tri_ID`, `eta_Ativa`, `eta_Ordem`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `caminhada_cam` (
  `cam_ID`             int(11)        NOT NULL AUTO_INCREMENT,
  `cam_igr_ID`         int(11)        NOT NULL,
  `cam_tri_ID`         int(11)        NOT NULL,
  `cam_per_ID`         mediumint(9) unsigned NOT NULL,
  `cam_Mentor`         mediumint(9) unsigned   DEFAULT NULL,
  `cam_Inicio`         date           NOT NULL,
  `cam_Status`         enum('andamento','pausada','concluida','desistiu') NOT NULL DEFAULT 'andamento',
  `cam_ConcluidaEm`    date                    DEFAULT NULL,
  `cam_Codigo`         char(10)                DEFAULT NULL,
  `cam_Observacao`     varchar(500)   NOT NULL DEFAULT '',
  `cam_CriadaPor`      int(11)                 DEFAULT NULL,
  `cam_CriadaEm`       datetime       NOT NULL,
  PRIMARY KEY (`cam_ID`),
  UNIQUE KEY `cam_pessoa_trilha` (`cam_tri_ID`, `cam_per_ID`),
  UNIQUE KEY `cam_codigo` (`cam_Codigo`),
  KEY `cam_igreja` (`cam_igr_ID`, `cam_Status`),
  KEY `cam_pessoa` (`cam_per_ID`),
  KEY `cam_mentor` (`cam_Mentor`, `cam_Status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `passo_pas` (
  `pas_ID`             int(11)        NOT NULL AUTO_INCREMENT,
  `pas_cam_ID`         int(11)        NOT NULL,
  `pas_eta_ID`         int(11)        NOT NULL,
  `pas_ConcluidoEm`    date           NOT NULL,
  `pas_Observacao`     varchar(255)   NOT NULL DEFAULT '',
  `pas_RegistradoPor`  int(11)                 DEFAULT NULL,
  PRIMARY KEY (`pas_ID`),
  UNIQUE KEY `pas_caminhada_etapa` (`pas_cam_ID`, `pas_eta_ID`),
  KEY `pas_etapa` (`pas_eta_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pedido_ora` (
  `ora_ID`             int(11)        NOT NULL AUTO_INCREMENT,
  `ora_igr_ID`         int(11)        NOT NULL,
  `ora_per_ID`         mediumint(9) unsigned   DEFAULT NULL,
  `ora_Nome`           varchar(100)   NOT NULL DEFAULT '',
  `ora_Contato`        varchar(100)   NOT NULL DEFAULT '',
  `ora_Categoria`      enum('saude','familia','financas','trabalho','espiritual','luto','gratidao','outro') NOT NULL DEFAULT 'outro',
  `ora_Texto`          text           NOT NULL,
  `ora_Privacidade`    enum('equipe','pastoral') NOT NULL DEFAULT 'equipe',
  `ora_Anonimo`        tinyint(1)     NOT NULL DEFAULT 0,
  `ora_Status`         enum('aberto','respondido','encerrado') NOT NULL DEFAULT 'aberto',
  `ora_Testemunho`     varchar(1000)  NOT NULL DEFAULT '',
  `ora_Origem`         enum('painel','portal') NOT NULL DEFAULT 'painel',
  `ora_ValidoAte`      date           NOT NULL,
  `ora_CriadoPor`      int(11)                 DEFAULT NULL,
  `ora_CriadoEm`       datetime       NOT NULL,
  `ora_AtualizadoEm`   datetime       NOT NULL,
  `ora_EncerradoEm`    datetime                DEFAULT NULL,
  PRIMARY KEY (`ora_ID`),
  KEY `ora_igreja` (`ora_igr_ID`, `ora_Status`, `ora_Privacidade`, `ora_CriadoEm`),
  KEY `ora_pessoa` (`ora_per_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `intercessor_itc` (
  `itc_ID`             int(11)        NOT NULL AUTO_INCREMENT,
  `itc_igr_ID`         int(11)        NOT NULL,
  `itc_per_ID`         mediumint(9) unsigned NOT NULL,
  `itc_Desde`          date           NOT NULL,
  PRIMARY KEY (`itc_ID`),
  UNIQUE KEY `itc_igreja_pessoa` (`itc_igr_ID`, `itc_per_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `oracao_orr` (
  `orr_ID`             int(11)        NOT NULL AUTO_INCREMENT,
  `orr_ora_ID`         int(11)        NOT NULL,
  `orr_per_ID`         mediumint(9) unsigned NOT NULL,
  `orr_Dia`            date           NOT NULL,
  PRIMARY KEY (`orr_ID`),
  UNIQUE KEY `orr_pedido_pessoa_dia` (`orr_ora_ID`, `orr_per_ID`, `orr_Dia`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `userconfig_ucfg` (`ucfg_per_id`, `ucfg_id`, `ucfg_name`, `ucfg_value`, `ucfg_type`, `ucfg_tooltip`, `ucfg_permission`, `ucfg_cat`)
VALUES (0, 22, 'bPastoral', '0', 'boolean', 'Permite ver pedidos de oração sigilosos e usar o gabinete pastoral', 'FALSE', 'SECURITY');

CREATE TABLE IF NOT EXISTS `atendimento_atd` (
  `atd_ID`             int(11)        NOT NULL AUTO_INCREMENT,
  `atd_igr_ID`         int(11)        NOT NULL,
  `atd_per_ID`         mediumint(9) unsigned   DEFAULT NULL,
  `atd_Nome`           varchar(100)   NOT NULL DEFAULT '',
  `atd_Contato`        varchar(100)   NOT NULL DEFAULT '',
  `atd_Pastor`         mediumint(9) unsigned   DEFAULT NULL,
  `atd_Tipo`           enum('aconselhamento','visita','casal','oracao','discipulado','outro') NOT NULL DEFAULT 'aconselhamento',
  `atd_Status`         enum('solicitado','agendado','realizado','cancelado','faltou') NOT NULL DEFAULT 'agendado',
  `atd_Inicio`         datetime                DEFAULT NULL,
  `atd_Duracao`        smallint(6)    NOT NULL DEFAULT 60,
  `atd_Local`          varchar(100)   NOT NULL DEFAULT '',
  `atd_Motivo`         varchar(500)   NOT NULL DEFAULT '',
  `atd_Preferencia`    varchar(200)   NOT NULL DEFAULT '',
  `atd_Origem`         enum('painel','portal') NOT NULL DEFAULT 'painel',
  `atd_CriadoPor`      int(11)                 DEFAULT NULL,
  `atd_CriadoEm`       datetime       NOT NULL,
  `atd_AtualizadoEm`   datetime       NOT NULL,
  PRIMARY KEY (`atd_ID`),
  KEY `atd_agenda` (`atd_igr_ID`, `atd_Status`, `atd_Inicio`),
  KEY `atd_pastor` (`atd_Pastor`, `atd_Inicio`),
  KEY `atd_pessoa` (`atd_per_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `anotacao_ant` (
  `ant_ID`             int(11)        NOT NULL AUTO_INCREMENT,
  `ant_igr_ID`         int(11)        NOT NULL,
  `ant_per_ID`         mediumint(9) unsigned   DEFAULT NULL,
  `ant_atd_ID`         int(11)                 DEFAULT NULL,
  `ant_Autor`          int(11)        NOT NULL,
  `ant_Texto`          text           NOT NULL,
  `ant_Sigilo`         enum('autor','pastoral') NOT NULL DEFAULT 'autor',
  `ant_CriadaEm`       datetime       NOT NULL,
  `ant_AtualizadaEm`   datetime       NOT NULL,
  PRIMARY KEY (`ant_ID`),
  KEY `ant_pessoa` (`ant_igr_ID`, `ant_per_ID`),
  KEY `ant_atendimento` (`ant_atd_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `acesso_sensivel_acs` (
  `acs_ID`             int(11)        NOT NULL AUTO_INCREMENT,
  `acs_igr_ID`         int(11)                 DEFAULT NULL,
  `acs_usr_ID`         int(11)        NOT NULL,
  `acs_Tipo`           varchar(30)    NOT NULL,
  `acs_Acao`           varchar(20)    NOT NULL,
  `acs_per_ID`         mediumint(9) unsigned   DEFAULT NULL,
  `acs_Registro`       int(11)                 DEFAULT NULL,
  `acs_Detalhe`        varchar(255)   NOT NULL DEFAULT '',
  `acs_IP`             varchar(45)    NOT NULL DEFAULT '',
  `acs_Em`             datetime       NOT NULL,
  PRIMARY KEY (`acs_ID`),
  KEY `acs_pessoa` (`acs_per_ID`, `acs_Em`),
  KEY `acs_usuario` (`acs_usr_ID`, `acs_Em`),
  KEY `acs_em` (`acs_Em`),
  KEY `acs_tipo` (`acs_Tipo`, `acs_Em`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `centro_custo_ccu` (
  `ccu_ID`             int(11)        NOT NULL AUTO_INCREMENT,
  `ccu_igr_ID`         int(11)        NOT NULL,
  `ccu_Nome`           varchar(80)    NOT NULL,
  `ccu_vmin_ID`        int(11)                 DEFAULT NULL,
  `ccu_Ativo`          tinyint(1)     NOT NULL DEFAULT 1,
  `ccu_CriadoEm`       datetime       NOT NULL,
  PRIMARY KEY (`ccu_ID`),
  KEY `ccu_igreja` (`ccu_igr_ID`, `ccu_Ativo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `lancamento_lan` (
  `lan_ID`             int(11)        NOT NULL AUTO_INCREMENT,
  `lan_igr_ID`         int(11)        NOT NULL,
  `lan_Tipo`           enum('pagar','receber') NOT NULL,
  `lan_Descricao`      varchar(150)   NOT NULL,
  `lan_Categoria`      varchar(30)    NOT NULL DEFAULT 'outros',
  `lan_ccu_ID`         int(11)                 DEFAULT NULL,
  `lan_Parte`          varchar(100)   NOT NULL DEFAULT '',
  `lan_Documento`      varchar(50)    NOT NULL DEFAULT '',
  `lan_Valor`          decimal(12,2)  NOT NULL,
  `lan_Vencimento`     date           NOT NULL,
  `lan_Status`         enum('aberto','pago','cancelado') NOT NULL DEFAULT 'aberto',
  `lan_PagoEm`         date                    DEFAULT NULL,
  `lan_ValorPago`      decimal(12,2)           DEFAULT NULL,
  `lan_Forma`          enum('pix','dinheiro','boleto','cartao','transferencia','debito','outro') DEFAULT NULL,
  `lan_Conciliado`     tinyint(1)     NOT NULL DEFAULT 0,
  `lan_Grupo`          varchar(20)    NOT NULL DEFAULT '',
  `lan_Parcela`        smallint(6)    NOT NULL DEFAULT 1,
  `lan_Parcelas`       smallint(6)    NOT NULL DEFAULT 1,
  `lan_Observacao`     varchar(500)   NOT NULL DEFAULT '',
  `lan_CriadoPor`      int(11)                 DEFAULT NULL,
  `lan_CriadoEm`       datetime       NOT NULL,
  `lan_AtualizadoEm`   datetime       NOT NULL,
  PRIMARY KEY (`lan_ID`),
  KEY `lan_vencimento` (`lan_igr_ID`, `lan_Status`, `lan_Vencimento`),
  KEY `lan_pagamento` (`lan_igr_ID`, `lan_PagoEm`),
  KEY `lan_centro` (`lan_ccu_ID`),
  KEY `lan_grupo` (`lan_Grupo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `orcamento_orc` (
  `orc_ID`             int(11)        NOT NULL AUTO_INCREMENT,
  `orc_igr_ID`         int(11)        NOT NULL,
  `orc_ccu_ID`         int(11)        NOT NULL,
  `orc_Ano`            smallint(6)    NOT NULL,
  `orc_Valor`          decimal(12,2)  NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`orc_ID`),
  UNIQUE KEY `orc_centro_ano` (`orc_ccu_ID`, `orc_Ano`),
  KEY `orc_igreja` (`orc_igr_ID`, `orc_Ano`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `extrato_ext` (
  `ext_ID`             int(11)        NOT NULL AUTO_INCREMENT,
  `ext_igr_ID`         int(11)        NOT NULL,
  `ext_Arquivo`        varchar(150)   NOT NULL DEFAULT '',
  `ext_Formato`        enum('ofx','csv') NOT NULL,
  `ext_Banco`          varchar(60)    NOT NULL DEFAULT '',
  `ext_Conta`          varchar(40)    NOT NULL DEFAULT '',
  `ext_Inicio`         date           NOT NULL,
  `ext_Fim`            date           NOT NULL,
  `ext_Saldo`          decimal(12,2)           DEFAULT NULL,
  `ext_ImportadoPor`   int(11)                 DEFAULT NULL,
  `ext_ImportadoEm`    datetime       NOT NULL,
  PRIMARY KEY (`ext_ID`),
  KEY `ext_igreja` (`ext_igr_ID`, `ext_Fim`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `extrato_item_exi` (
  `exi_ID`             int(11)        NOT NULL AUTO_INCREMENT,
  `exi_igr_ID`         int(11)        NOT NULL,
  `exi_ext_ID`         int(11)        NOT NULL,
  `exi_Data`           date           NOT NULL,
  `exi_Valor`          decimal(12,2)  NOT NULL,
  `exi_Descricao`      varchar(255)   NOT NULL DEFAULT '',
  `exi_Documento`      varchar(60)    NOT NULL DEFAULT '',
  `exi_Chave`          char(40)       NOT NULL,
  `exi_Situacao`       enum('pendente','conciliado','ignorado') NOT NULL DEFAULT 'pendente',
  `exi_lan_ID`         int(11)                 DEFAULT NULL,
  `exi_dep_ID`         int(11)                 DEFAULT NULL,
  `exi_Baixou`         tinyint(1)     NOT NULL DEFAULT 0,
  `exi_ConciliadoPor`  int(11)                 DEFAULT NULL,
  `exi_ConciliadoEm`   datetime                DEFAULT NULL,
  PRIMARY KEY (`exi_ID`),
  UNIQUE KEY `exi_chave` (`exi_igr_ID`, `exi_Chave`),
  KEY `exi_extrato` (`exi_ext_ID`, `exi_Data`),
  KEY `exi_lancamento` (`exi_lan_ID`),
  KEY `exi_deposito` (`exi_dep_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pedido_titular_ptt` (
  `ptt_ID`          int(11)               NOT NULL AUTO_INCREMENT,
  `ptt_igr_ID`      int(11)               NOT NULL,
  `ptt_per_ID`      mediumint(9) unsigned NOT NULL,
  `ptt_Tipo`        varchar(20)           NOT NULL,
  `ptt_Detalhe`     varchar(1000)         NOT NULL DEFAULT '',
  `ptt_Status`      enum('aberto','atendido','recusado') NOT NULL DEFAULT 'aberto',
  `ptt_Resposta`    varchar(1000)         NOT NULL DEFAULT '',
  `ptt_Origem`      varchar(10)           NOT NULL DEFAULT 'portal',
  `ptt_CriadoEm`    datetime              NOT NULL,
  `ptt_Prazo`       date                  NOT NULL,
  `ptt_AtendidoEm`  datetime                       DEFAULT NULL,
  `ptt_AtendidoPor` int(11)                        DEFAULT NULL,
  PRIMARY KEY (`ptt_ID`),
  KEY `ptt_fila` (`ptt_igr_ID`, `ptt_Status`, `ptt_Prazo`),
  KEY `ptt_pessoa` (`ptt_per_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tratamento_dados_tdd` (
  `tdd_ID`         int(11)       NOT NULL AUTO_INCREMENT,
  `tdd_Finalidade` varchar(120)  NOT NULL,
  `tdd_Dados`      varchar(300)  NOT NULL DEFAULT '',
  `tdd_BaseLegal`  varchar(30)   NOT NULL,
  `tdd_Sensivel`   tinyint(1)    NOT NULL DEFAULT 0,
  `tdd_Retencao`   varchar(150)  NOT NULL DEFAULT '',
  `tdd_Ordem`      int(11)       NOT NULL DEFAULT 0,
  PRIMARY KEY (`tdd_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Emauz 7.9.0.44: o financeiro (pagamentos e promessas) passa a ter igreja, e cada igreja ganha seu domínio.

SET @_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='igreja_igr' AND COLUMN_NAME='igr_Dominio')=0,
    'ALTER TABLE `igreja_igr` ADD COLUMN `igr_Dominio` varchar(190) NULL DEFAULT NULL',
    'DO 0'
);
PREPARE _s FROM @_sql;
EXECUTE _s;
DEALLOCATE PREPARE _s;

SET @_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='pledge_plg' AND COLUMN_NAME='plg_igr_ID')=0,
    'ALTER TABLE `pledge_plg` ADD COLUMN `plg_igr_ID` int(11) NOT NULL DEFAULT 1, ADD INDEX `idx_plg_igr_ID` (`plg_igr_ID`), ADD CONSTRAINT `fk_plg_igr_ID` FOREIGN KEY (`plg_igr_ID`) REFERENCES `igreja_igr` (`igr_ID`)',
    'DO 0'
);
PREPARE _s FROM @_sql;
EXECUTE _s;
DEALLOCATE PREPARE _s;

-- Cada lançamento fica na igreja do depósito; sem depósito (promessas), na da família.
UPDATE `pledge_plg` p
  LEFT JOIN `deposit_dep` d ON d.`dep_ID` = p.`plg_depID`
  LEFT JOIN `family_fam` f ON f.`fam_ID` = p.`plg_FamID`
   SET p.`plg_igr_ID` = COALESCE(d.`dep_igr_ID`, f.`fam_igr_ID`, 1);

-- Emauz 7.9.0.46: assinaturas dos clientes (cobrança mensal pelo Mercado Pago).

CREATE TABLE IF NOT EXISTS `assinatura_asn` (
  `asn_ID`        int(11)       NOT NULL AUTO_INCREMENT,
  `asn_Codigo`    char(32)      NOT NULL,
  `asn_Cliente`   varchar(150)  NOT NULL,
  `asn_Responsavel` varchar(100)         DEFAULT NULL,
  `asn_Email`     varchar(100)  NOT NULL,
  `asn_Telefone`  varchar(30)            DEFAULT NULL,
  `asn_Plano`     varchar(20)   NOT NULL,
  `asn_Valor`     decimal(10,2) NOT NULL,
  `asn_Dominio`   varchar(190)           DEFAULT NULL,
  `asn_MpId`      varchar(80)            DEFAULT NULL,
  `asn_Link`      varchar(500)           DEFAULT NULL,
  `asn_Situacao`  varchar(20)   NOT NULL DEFAULT 'pendente',
  `asn_PagaAte`   date                   DEFAULT NULL,
  `asn_AtivadaEm` date                   DEFAULT NULL,
  `asn_Forma`     varchar(20)   NOT NULL DEFAULT 'mercadopago',
  `asn_Observacao` varchar(255)          DEFAULT NULL,
  `asn_CriadaEm`  datetime      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`asn_ID`),
  UNIQUE KEY `asn_codigo` (`asn_Codigo`),
  KEY `idx_asn_MpId` (`asn_MpId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Emauz 7.9.1.1: interessados no produto e Revisão de Vidas.

CREATE TABLE IF NOT EXISTS `interessado_itr` (
  `itr_ID`       int(11)      NOT NULL AUTO_INCREMENT,
  `itr_Nome`     varchar(100) NOT NULL,
  `itr_Igreja`   varchar(150) NOT NULL,
  `itr_Telefone` varchar(30)           DEFAULT NULL,
  `itr_Email`    varchar(100)          DEFAULT NULL,
  `itr_Cidade`   varchar(100)          DEFAULT NULL,
  `itr_Mensagem` text                  DEFAULT NULL,
  `itr_Atendido` tinyint(1)   NOT NULL DEFAULT 0,
  `itr_CriadoEm` datetime     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`itr_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `revisao_evento_rve` (
  `rve_ID`            int(11)       NOT NULL AUTO_INCREMENT,
  `rve_Nome`          varchar(100)  NOT NULL,
  `rve_Inicio`        date          NOT NULL,
  `rve_Fim`           date          NOT NULL,
  `rve_Local`         varchar(150)           DEFAULT NULL,
  `rve_Vagas`         int(11)                DEFAULT NULL,
  `rve_Valor`         decimal(10,2)          DEFAULT NULL,
  `rve_Fundo`         tinyint(3)             DEFAULT NULL,
  `rve_InscricoesAte` date                   DEFAULT NULL,
  `rve_Encerrado`     tinyint(1)    NOT NULL DEFAULT 0,
  `rve_CriadoEm`      datetime      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`rve_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `revisao_candidato_rvc` (
  `rvc_ID`             int(11)               NOT NULL AUTO_INCREMENT,
  `rvc_rve_ID`         int(11)               NOT NULL,
  `rvc_per_ID`         mediumint(9) unsigned NOT NULL,
  `rvc_Lider`          mediumint(9) unsigned          DEFAULT NULL,
  `rvc_Etapa`          varchar(20)           NOT NULL DEFAULT 'indicado',
  `rvc_ProximoContato` date                           DEFAULT NULL,
  `rvc_Desistiu`       tinyint(1)            NOT NULL DEFAULT 0,
  `rvc_Motivo`         varchar(200)                   DEFAULT NULL,
  `rvc_InscritoEm`     datetime                       DEFAULT NULL,
  `rvc_CriadoEm`       datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `rvc_AtualizadoEm`   datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`rvc_ID`),
  UNIQUE KEY `rvc_pessoa_uq` (`rvc_rve_ID`, `rvc_per_ID`),
  KEY `rvc_lider_idx` (`rvc_Lider`),
  KEY `rvc_per_idx` (`rvc_per_ID`),
  CONSTRAINT `fk_rvc_revisao` FOREIGN KEY (`rvc_rve_ID`) REFERENCES `revisao_evento_rve` (`rve_ID`) ON DELETE CASCADE,
  CONSTRAINT `fk_rvc_pessoa`  FOREIGN KEY (`rvc_per_ID`) REFERENCES `person_per` (`per_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `revisao_historico_rvh` (
  `rvh_ID`     int(11)               NOT NULL AUTO_INCREMENT,
  `rvh_rvc_ID` int(11)               NOT NULL,
  `rvh_Tipo`   varchar(20)           NOT NULL,
  `rvh_Nota`   text                           DEFAULT NULL,
  `rvh_Autor`  mediumint(9) unsigned          DEFAULT NULL,
  `rvh_Em`     datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`rvh_ID`),
  KEY `rvh_candidato_idx` (`rvh_rvc_ID`),
  CONSTRAINT `fk_rvh_candidato` FOREIGN KEY (`rvh_rvc_ID`) REFERENCES `revisao_candidato_rvc` (`rvc_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `revisao_tarefa_rvt` (
  `rvt_ID`          int(11)               NOT NULL AUTO_INCREMENT,
  `rvt_rvc_ID`      int(11)               NOT NULL,
  `rvt_Responsavel` mediumint(9) unsigned          DEFAULT NULL,
  `rvt_Titulo`      varchar(200)          NOT NULL,
  `rvt_Chave`       varchar(40)                    DEFAULT NULL,
  `rvt_VenceEm`     date                  NOT NULL,
  `rvt_ConcluidaEm` datetime                       DEFAULT NULL,
  `rvt_AvisadaEm`   datetime                       DEFAULT NULL,
  `rvt_CriadaEm`    datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`rvt_ID`),
  UNIQUE KEY `rvt_chave_uq` (`rvt_rvc_ID`, `rvt_Chave`),
  KEY `rvt_responsavel_idx` (`rvt_Responsavel`, `rvt_ConcluidaEm`),
  CONSTRAINT `fk_rvt_candidato` FOREIGN KEY (`rvt_rvc_ID`) REFERENCES `revisao_candidato_rvc` (`rvc_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Emauz 7.9.1.2: ficha de inscrição, pagamento e logística da Revisão de Vidas.

CREATE TABLE IF NOT EXISTS `revisao_ficha_rvf` (
  `rvf_ID`                   int(11)      NOT NULL AUTO_INCREMENT,
  `rvf_rvc_ID`               int(11)      NOT NULL,
  `rvf_Codigo`               char(25)     NOT NULL,
  `rvf_Nascimento`           date                  DEFAULT NULL,
  `rvf_Telefone`             varchar(30)           DEFAULT NULL,
  `rvf_Email`                varchar(100)          DEFAULT NULL,
  `rvf_EmergenciaNome`       varchar(100)          DEFAULT NULL,
  `rvf_EmergenciaTelefone`   varchar(30)           DEFAULT NULL,
  `rvf_EmergenciaParentesco` varchar(40)           DEFAULT NULL,
  `rvf_Saude`                text                  DEFAULT NULL,
  `rvf_Alergias`             text                  DEFAULT NULL,
  `rvf_Medicamentos`         text                  DEFAULT NULL,
  `rvf_Alimentacao`          text                  DEFAULT NULL,
  `rvf_Camiseta`             varchar(5)            DEFAULT NULL,
  `rvf_Observacoes`          text                  DEFAULT NULL,
  `rvf_AceiteEm`             datetime              DEFAULT NULL,
  `rvf_PreenchidaEm`         datetime              DEFAULT NULL,
  `rvf_CriadaEm`             datetime     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`rvf_ID`),
  UNIQUE KEY `rvf_candidato_uq` (`rvf_rvc_ID`),
  UNIQUE KEY `rvf_codigo_uq` (`rvf_Codigo`),
  CONSTRAINT `fk_rvf_candidato` FOREIGN KEY (`rvf_rvc_ID`) REFERENCES `revisao_candidato_rvc` (`rvc_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `revisao_pagamento_rvp` (
  `rvp_ID`       int(11)               NOT NULL AUTO_INCREMENT,
  `rvp_rvc_ID`   int(11)               NOT NULL,
  `rvp_ctb_ID`   int(11)                        DEFAULT NULL,
  `rvp_Valor`    decimal(10,2)         NOT NULL,
  `rvp_Forma`    varchar(20)           NOT NULL DEFAULT 'pix',
  `rvp_PagoEm`   datetime                       DEFAULT NULL,
  `rvp_Autor`    mediumint(9) unsigned          DEFAULT NULL,
  `rvp_CriadoEm` datetime              NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`rvp_ID`),
  UNIQUE KEY `rvp_contribuicao_uq` (`rvp_ctb_ID`),
  KEY `rvp_candidato_idx` (`rvp_rvc_ID`),
  CONSTRAINT `fk_rvp_candidato` FOREIGN KEY (`rvp_rvc_ID`) REFERENCES `revisao_candidato_rvc` (`rvc_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `revisao_quarto_rvq` (
  `rvq_ID`         int(11)      NOT NULL AUTO_INCREMENT,
  `rvq_rve_ID`     int(11)      NOT NULL,
  `rvq_Nome`       varchar(60)  NOT NULL,
  `rvq_Capacidade` int(11)      NOT NULL,
  `rvq_Publico`    varchar(10)  NOT NULL DEFAULT 'misto',
  PRIMARY KEY (`rvq_ID`),
  KEY `rvq_revisao_idx` (`rvq_rve_ID`),
  CONSTRAINT `fk_rvq_revisao` FOREIGN KEY (`rvq_rve_ID`) REFERENCES `revisao_evento_rve` (`rve_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `revisao_servo_rvs` (
  `rvs_ID`     int(11)               NOT NULL AUTO_INCREMENT,
  `rvs_rve_ID` int(11)               NOT NULL,
  `rvs_per_ID` mediumint(9) unsigned NOT NULL,
  `rvs_Funcao` varchar(60)           NOT NULL,
  `rvs_rvq_ID` int(11)                        DEFAULT NULL,
  PRIMARY KEY (`rvs_ID`),
  UNIQUE KEY `rvs_pessoa_uq` (`rvs_rve_ID`, `rvs_per_ID`),
  KEY `rvs_quarto_idx` (`rvs_rvq_ID`),
  CONSTRAINT `fk_rvs_revisao` FOREIGN KEY (`rvs_rve_ID`) REFERENCES `revisao_evento_rve` (`rve_ID`) ON DELETE CASCADE,
  CONSTRAINT `fk_rvs_pessoa` FOREIGN KEY (`rvs_per_ID`) REFERENCES `person_per` (`per_ID`) ON DELETE CASCADE,
  CONSTRAINT `fk_rvs_quarto` FOREIGN KEY (`rvs_rvq_ID`) REFERENCES `revisao_quarto_rvq` (`rvq_ID`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `revisao_candidato_rvc`
  ADD COLUMN `rvc_rvq_ID` int(11) DEFAULT NULL AFTER `rvc_InscritoEm`,
  ADD COLUMN `rvc_Transporte` varchar(20) DEFAULT NULL AFTER `rvc_rvq_ID`,
  ADD COLUMN `rvc_CheckinEm` datetime DEFAULT NULL AFTER `rvc_Transporte`,
  ADD KEY `rvc_quarto_idx` (`rvc_rvq_ID`),
  ADD CONSTRAINT `fk_rvc_quarto` FOREIGN KEY (`rvc_rvq_ID`) REFERENCES `revisao_quarto_rvq` (`rvq_ID`) ON DELETE SET NULL;

ALTER TABLE `igreja_igr`
  ADD COLUMN `igr_NomeExibicao` varchar(100) DEFAULT NULL AFTER `igr_Cor`,
  ADD COLUMN `igr_CorPrimaria` char(7) DEFAULT NULL AFTER `igr_NomeExibicao`,
  ADD COLUMN `igr_CorSecundaria` char(7) DEFAULT NULL AFTER `igr_CorPrimaria`,
  ADD COLUMN `igr_CorDestaque` char(7) DEFAULT NULL AFTER `igr_CorSecundaria`;
