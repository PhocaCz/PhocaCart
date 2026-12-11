<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
defined('_JEXEC') or die();

use Phoca\Component\Phocacart\Administrator\Product\Product;
use Phoca\Component\Phocacart\Administrator\Related\Related;
use Phoca\Component\Phocacart\Administrator\Utils\Utils;
function filter_xml($matches) {
    return trim(htmlspecialchars($matches[1]));
}


$paramsC 				= Utils::getComponentParameters();
$import_export_type		= $paramsC->get( 'import_export_type', 0 );
$import_column			= $paramsC->get( 'import_column', 1 );

$d 		= $displayData;
$data	= [];

$xml = false;
$csv = false;
if (isset($d['file_type']) && $d['file_type'] == 1) {
	$xml = true;
	$csv = false;
} else if (isset($d['file_type']) && $d['file_type'] == 0) {
	$csv = true;
	$xml = false;
}

$productIdChange = [];// Needed for related table, when the product changes its ID (autoincrement), recreat related table




if($xml) {
	// --------
	// XML
	if (!empty($d['products'])){
		foreach($d['products'] as $k => $v) {

			$data = [];

			if (isset($v['item']) && $v['item'] != '') {


				$item = simplexml_load_string($v['item'], null, LIBXML_NOCDATA);

				// Remove @attributes in case xml includes parameters (this can be enabled by customization)
				// See comment in components\com_phocacart\layouts\product_export.php - line cca 36
				/*
				foreach($item as $k => $v) {
					switch($k) {
						//case 'tax':
						case 'categories':
						//case 'manufacturer':
						case 'images':
						case 'attributes':
						case 'specifications':
						case 'discounts':
						case 'related':
						case 'tags':
							$item2[$k] = $v;
						break;

						default:
							$item2[$k] = (string)$item->$k;
						break;
					}
				}

				$json = json_encode($item2);*/

				$json = json_encode($item);
				$data = json_decode($json, true);


				$data['tax_id'] 				= [];
				$data['manufacturer_id'] 		= [];
				$data['catid_multiple']			= [];
				$data['catid_multiple_ordering']= [];


				// TITLE
				// No title - skip
				if (isset($data['title']) && $data['title'] == '') {
					continue;
				}

				// TAX
				// Specific rules
				if (isset($data['tax'])) {
					$data['tax_id'] = Utils::getIntFromString($data['tax']);
					unset($data['tax']);
				}

				// MANUFACTURER
				if (isset($data['manufacturer'])) {
					$data['manufacturer_id'] = Utils::getIntFromString($data['manufacturer']);
					unset($data['manufacturer']);
				}

				// CATEGORY
				if (!empty($data['categories']['category'])) {

					if (isset($data['categories']['category']['id']) && $data['categories']['category']['ordering']) {

						$idC = (int)Utils::getIntFromString($data['categories']['category']['id']);
						$data['catid_multiple'][0] 				= (int)Utils::getIntFromString($idC);
						$data['catid_multiple_ordering'][$idC]	= (int)$data['categories']['category']['ordering'];

					} else if (is_array($data['categories']['category'])) {

						$categories = $data['categories']['category'];
						foreach($categories as $kC => $vC) {
							$idC = (int)Utils::getIntFromString($vC['id']);
							$data['catid_multiple'][] 				= $idC;
							$data['catid_multiple_ordering'][$idC]	= $vC['ordering'];
						}

					} else {
						// skip
						continue;
					}
				}

				if(empty($data['catid_multiple'])) {
					// skip no category found
					continue;
				}

				// IMAGES
				if (!empty($data['images']['image'])) {

					if (is_array($data['images']['image'])) {
						$images 					= $data['images']['image'];
						$data['images'] 			= [];
						foreach($images as $kI => $vI) {
							$data['images'][]['image'] = $vI;
						}
					} else {
						$image 						= $data['images']['image'];
						$data['images'] 			= [];
						$data['images'][0]['image'] = $image;
					}

				} else {
					$data['images'] = [];
				}

				// ATTRIBUTES
				if (!empty($data['attributes']['attribute'])) {

					if (isset($data['attributes']['attribute']['id'])) {
						// ATTRIBUTES STRING
						$attribute 			= $data['attributes']['attribute'];
						$data['attributes'] = [];

						// OPTIONS
						if (isset($attribute['options']['option']['id'])) {
							// OPTION STRING
							$option = $attribute['options']['option'];
							unset($attribute['options']['option']);
							$attribute['options'][0] = $option;
						} else if (isset($attribute['options']['option']) && is_array($attribute['options']['option'])) {
							// OPTIONS ARRAY
							$attribute['options'] = $attribute['options']['option'];
						}

						$data['attributes'][0]	= $attribute;


					} else if (is_array($data['attributes']['attribute'])) {
						// ATTRIBUTES ARRAY
						$attributes 			= $data['attributes']['attribute'];
						$data['attributes'] 	= [];

						// OPTIONS

						foreach($attributes as $kA => $vA) {
							if (isset($vA['options']['option']['id'])) {
								// OPTION STRING
								$option = $vA['options']['option'];
								unset($attributes[$kA]['options']['option']);
								$attributes[$kA]['options'][0] = $option;
							} else if (isset($vA['options']['option']) && is_array($vA['options']['option'])) {
								// OPTIONS ARRAY
								$attributes[$kA]['options'] = $vA['options']['option'];
							}
						}
						$data['attributes']		= $attributes;

					}


				} else {
					$data['attributes'] = [];
				}

				// SPECIFICATIONS
				if (!empty($data['specifications']['specification'])) {

					if (isset($data['specifications']['specification']['id'])) {
						// SPECIFICATIONS STRING
						$specification 				= $data['specifications']['specification'];
						$data['specifications'] 	= [];
						$data['specifications'][0]	= $specification;
					} else if (is_array($data['specifications']['specification'])) {
						// SPECIFICATIONS ARRAY
						$specifications 			= $data['specifications']['specification'];
						$data['specifications'] 	= [];
						$data['specifications']		= $specifications;

					}
				} else {
					$data['specifications'] = [];
				}

				// ADVANCED STOCK OPTIONS
				if (!empty($data['advanced_stock_options']['advanced_stock_option'])) {

					if (isset($data['advanced_stock_options']['advanced_stock_option']['id'])) {
						// ADVANCED STOCK OPTIONS
						$aso 								= $data['advanced_stock_options']['advanced_stock_option'];
						$data['advanced_stock_options'] 	= [];
						$data['advanced_stock_options'][0]	= $aso;
					} else if (is_array($data['advanced_stock_options']['advanced_stock_option'])) {
						// ADVANCED STOCK OPTIONS
						$asos 								= $data['advanced_stock_options']['advanced_stock_option'];
						$data['advanced_stock_options'] 	= [];
						$data['advanced_stock_options']		= $asos;

					}
				} else {
					$data['advanced_stock_options'] = [];
				}

				// DISCOUNTS
				if (!empty($data['discounts']['discount'])) {

					if (isset($data['discounts']['discount']['id'])) {
						// DISCOUNTS STRING
						$discount 				= $data['discounts']['discount'];
						$data['discounts'] 	= [];
						$data['discounts'][0]	= $discount;
					} else if (is_array($data['discounts']['discount'])) {
						// DISCOUNTS ARRAY
						$discounts 			= $data['discounts']['discount'];
						$data['discounts'] 	= [];
						$data['discounts']	= $discounts;

					}
				} else {
					$data['discounts'] = [];
				}

				// GROUPS IN DISCOUNT
				if (!empty($data['discounts'])) {
					foreach ($data['discounts'] as $kD => $vD) {

						if (!empty($data['discounts'][$kD]['groups']['group'])) {

							if (is_array($data['discounts'][$kD]['groups']['group']) && isset($data['discounts'][$kD]['groups']['group'][0])) {

								$groups 						= $data['discounts'][$kD]['groups']['group'];
								$data['discounts'][$kD]['groups'] 	= [];

								foreach($groups as $kG => $vG) {
									if (isset($vG['id'])) {
										$data['discounts'][$kD]['groups'][] = (int)Utils::getIntFromString($vG['id']);
									}
								}
							} else {
								$group 						= $data['discounts'][$kD]['groups']['group'];

								$data['discounts'][$kD]['groups'] 			= [];
								$data['discounts'][$kD]['groups'][0] 		= (int)Utils::getIntFromString($group['id']);
							}

						} else {
							$data['discounts'][$kD]['groups'] = [];
						}
					}
				}


				// GROUPS (USER)
				if (!empty($data['groups']['group'])) {

					if (is_array($data['groups']['group']) && isset($data['groups']['group'][0])) {
						$groups 					= $data['groups']['group'];
						$data['groups'] 			= [];

						foreach($groups as $kG => $vG) {

							if (isset($vG['id'])) {
								$data['groups'][] = (int)Utils::getIntFromString($vG['id']);

							}
						}

					} else {
						$group 						= $data['groups']['group'];

						$data['groups'] 			= [];
						$data['groups'][0] 			= (int)Utils::getIntFromString($group['id']);
					}

				} else {
					$data['groups'] = [];
				}


				// PRICE GROUPS
				if (!empty($data['price_groups']['price_group'])) {

					if (is_array($data['price_groups']['price_group']) && isset($data['price_groups']['price_group'][0])) {

						$groups 					= $data['price_groups']['price_group'];
						$data['price_groups'] 		= [];
						foreach($groups as $kG => $vG) {

							$data['price_groups'][$kG]['id'] 			= (int)Utils::getIntFromString($vG['id']);
							$data['price_groups'][$kG]['product_id'] 	= (int)Utils::getIntFromString($vG['product_id']);
							$data['price_groups'][$kG]['group_id'] 		= (int)Utils::getIntFromString($vG['group_id']);
							$data['price_groups'][$kG]['price'] 		= $vG['price'];
						}
					} else {
						$group 						= $data['price_groups']['price_group'];

						$data['price_groups'] 			= [];
						$data['price_groups'][0]['id'] 			= (int)Utils::getIntFromString($group['id']);
						$data['price_groups'][0]['product_id'] 	= (int)Utils::getIntFromString($group['product_id']);
						$data['price_groups'][0]['group_id'] 	= (int)Utils::getIntFromString($group['group_id']);
						$data['price_groups'][0]['price'] 		= $group['price'];
					}


				} else {
					$data['price_groups'] = [];
				}

				// POINT GROUPS
				if (!empty($data['point_groups']['point_group'])) {

					if (is_array($data['point_groups']['point_group']) && isset($data['point_groups']['point_group'][0])) {
						$groups 					= $data['point_groups']['point_group'];
						$data['point_groups'] 		= [];
						foreach($groups as $kG => $vG) {
							$data['point_groups'][$kG]['id'] 			= (int)Utils::getIntFromString($vG['id']);
							$data['point_groups'][$kG]['product_id'] 	= (int)Utils::getIntFromString($vG['product_id']);
							$data['point_groups'][$kG]['group_id'] 		= (int)Utils::getIntFromString($vG['group_id']);
							$data['point_groups'][$kG]['points_received'] = $vG['points_received'];
						}
					} else {
						$group 						= $data['point_groups']['point_group'];

						$data['point_groups'] 			= [];
						$data['point_groups'][0]['id'] 			= (int)Utils::getIntFromString($group['id']);
						$data['point_groups'][0]['product_id'] 	= (int)Utils::getIntFromString($group['product_id']);
						$data['point_groups'][0]['group_id'] 	= (int)Utils::getIntFromString($group['group_id']);
						$data['point_groups'][0]['points_received'] = $group['points_received'];
					}

				} else {
					$data['point_groups'] = [];
				}


				// PRICE HISTORIES
				if (!empty($data['price_histories']['price_history'])) {

					if (is_array($data['price_histories']['price_history']) && isset($data['price_histories']['price_history'][0])) {

						$histories 					= $data['price_histories']['price_history'];
						$data['price_histories'] 		= [];
						foreach($histories as $kG => $vG) {

							$data['price_histories'][$kG]['id'] 			= (int)Utils::getIntFromString($vG['id']);
							$data['price_histories'][$kG]['product_id'] 	= (int)Utils::getIntFromString($vG['product_id']);
							$data['price_histories'][$kG]['date'] 			= $vG['date'];
							$data['price_histories'][$kG]['price'] 			= $vG['price'];
						}
					} else {
						$group 						= $data['price_histories']['price_history'];

						$data['price_histories'] 			= [];
						$data['price_histories'][0]['id'] 			= (int)Utils::getIntFromString($group['id']);
						$data['price_histories'][0]['product_id'] 	= (int)Utils::getIntFromString($group['product_id']);
						$data['price_histories'][0]['date'] 		= $group['date'];
						$data['price_histories'][0]['price'] 		= $group['price'];
					}


				} else {
					$data['price_histories'] = [];
				}


				// RELATED
				if (!empty($data['related']['related_product'])) {

					if (is_array($data['related']['related_product']) && isset($data['related']['related_product'][0])) {
						$relateds 					= $data['related']['related_product'];
						$data['related'] 			= [];
						foreach($relateds as $kR => $vR) {
							$data['related'][] = (int)Utils::getIntFromString($vR);
						}
					} else {
						$related 			= $data['related']['related_product'];
						$data['related'] 	= [];
						$data['related'][0] = (int)Utils::getIntFromString($related);
					}

				} else {
					$data['related'] = [];
				}


                // 5.0.0 change
                //$data['related'] = implode(',', $data['related']);
                $relatedToStore = [];
                if (!empty($data['related'])) {
                    foreach ($data['related'] as $kR => $vR) {
                        $relatedToStore[$kR]['id'] = $vR;
                        $relatedToStore[$kR]['related_type'] = 2;

                    }
                }
                $data['related'] = $relatedToStore;



				// TAG
				if (!empty($data['tags']['tag'])) {

					if (isset($data['tags']['tag']['id'])) {
						// TAG STRING
						$tag 				= $data['tags']['tag'];
						$data['tags'] 		= [];
						$data['tags'][0]	= Utils::getIntFromString($tag);
					} else if (is_array($data['tags']['tag'])) {
						// TAGS ARRAY
						$tags = $data['tags']['tag'];
						$data['tags'] 	= [];
						foreach($tags as $kT => $vT) {
							$vT = (int)Utils::getIntFromString($vT);
							$data['tags'][] 				= $vT;
						}
					}
				} else {
					$data['tags'] = [];
				}

				// LABELS
				if (!empty($data['taglabels']['label'])) {

					if (isset($data['taglabels']['label']['id'])) {
						// TAG STRING
						$tag 				    = $data['taglabels']['label'];
						$data['taglabels'] 		= [];
						$data['taglabels'][0]	= Utils::getIntFromString($tag);
					} else if (is_array($data['taglabels']['label'])) {
						// TAGS ARRAY
						$tags = $data['taglabels']['label'];
						$data['taglabels'] 	= [];
						foreach($tags as $kT => $vT) {
							$vT = (int)Utils::getIntFromString($vT);
							$data['taglabels'][] 				= $vT;
						}
					}
				} else {
					$data['taglabels'] = [];
				}

				// ADDITIONAL DOWNLOAD FILES
				if (!empty($data['additional_download_files']['additional_download_file'])) {

					if (isset($data['additional_download_files']['additional_download_file']['id'])) {
						// ADDITIONAL DOWNLOAD FILES STRING
						$files 				= $data['additional_download_files']['additional_download_file'];
						$data['additional_download_files'] 	= [];
						$data['additional_download_files'][0]	= $files;
					} else if (is_array($data['additional_download_files']['additional_download_file'])) {
						// ADDITIONAL DOWNLOAD FILES ARRAY
						$files 			= $data['additional_download_files']['additional_download_file'];
						$data['additional_download_files'] 	= [];
						$data['additional_download_files']		= $files;

					}
				} else {
					$data['additional_download_files'] = [];
				}

				// PARAMETERS

                if (isset($data['items_parameter']['parameter']['id'])) {
                    // PARAMETER STRING
                    $parameters = $data['items_parameter']['parameter'];

                    $data['items_parameter'] = [];
                    $data['items_parameter']['parameter'][0] = $parameters;
                }

                if (!empty($data['items_parameter']['parameter'])) {

                    $parameters = $data['items_parameter']['parameter'];
                    $data['items_parameter'] = [];
                    foreach($parameters as $kP => $vP) {

                        if (isset($vP['id']) && (int)$vP['id'] > 0) {
                            $vPId = (int)$vP['id'];
                            if(!empty($vP['values']['value'])) {

                                if (isset($vP['values']['value']['id'])) {
                                    // VALUES STRING
                                    $data['items_parameter'][$vPId][] = (int)Utils::getIntFromString($vP['values']['value']['id']);
                                } else if (is_array($vP['values']['value'])) {
                                    // ADDITIONAL DOWNLOAD FILES ARRAY
                                    foreach ($vP['values']['value'] as $kPV => $vPV) {
                                        if (isset($vPV['id']) && (int)$vPV['id'] > 0) {
                                            $data['items_parameter'][$vPId][] = (int)Utils::getIntFromString($vPV['id']);
                                        }
                                    }
                                }
                            }
                        }
                    }
				} else {
					$data['items_parameter'] = [];
				}


				// correct simple xml
				foreach($data as $k2 => $v2) {

					if (!isset($v2)) {
						$data[$k2] = '';
					} else if (is_array($v2) && empty($v2)) {
						$data[$k2] = '';
					}
				}
				$a[] = $data;
				$newId = Product::storeProduct($data, $import_column);
				if ($newId > 0) {
					$productIdChange[$newId] = $data['id'];
				}
			}
		}

		Related::correctProductId($productIdChange);// needed for related when new IDs are created by auto increment
	}
} else {

	// --------
	// CSV
	if (isset($d['productcolumns'][0]['item']) && ($d['productcolumns'][0]['item'] != '')) {
		$pcAH = str_getcsv($d['productcolumns'][0]['item'], ';', '"');

		if (!empty($d['products'])){
			foreach($d['products'] as $k => $v) {

				if (isset($v['item']) && $v['item'] != '') {
					$pcAP = str_getcsv($v['item'], ';', '"');


					if (!empty($pcAH) && !empty($pcAP)) {

						$cPcAH = count($pcAH);
						$cPcAP = count($pcAP);
						if ($cPcAH > $cPcAP) {
							$pcAP = array_pad($pcAP, $cPcAH, '');
						} else if ($cPcAH < $cPcAP) {
							$pcAH = array_pad($pcAH, $cPcAP, '');
						}


						$data = array_combine($pcAH, $pcAP);

						$data['tax_id'] 				= [];
						$data['manufacturer_id'] 		= [];
						$data['catid_multiple']			= [];
						$data['catid_multiple_ordering']= [];



						// No title - skip
						if (isset($data['title']) && $data['title'] == '') {
							continue;
						}

						// Specific rules
						if (isset($data['tax'])) {
							$data['tax_id'] = Utils::getIntFromString($data['tax']);
							unset($data['tax']);
						}

						if (isset($data['manufacturer'])) {
							$data['manufacturer_id'] = Utils::getIntFromString($data['manufacturer']);
							unset($data['manufacturer']);
						}

						if (isset($data['categories'])) {


							$categories = json_decode($data['categories'], true);

							if (!empty($categories)) {

								foreach($categories as $kC => $vC) {
									$idC = (int)Utils::getIntFromString($vC['id']);
									$data['catid_multiple'][] 				= $idC;
									$data['catid_multiple_ordering'][$idC]	= $vC['ordering'];
								}
							} else {
								// No categories - skip
								continue;
							}

							unset($data['categories']);
						}

						if (isset($data['images'])) {
							$images = [];
							if ($data['images'] != '') {
								$images = explode("|", $data['images']);
							}

							$data['images'] = [];
							if (!empty($images)) {
								foreach($images as $kI => $vI) {
									$data['images'][]['image'] = $vI;
								}
							}
						}

						if (isset($data['attributes'])) {
							$data['attributes'] = json_decode($data['attributes'], true);
						}

						if (isset($data['specifications'])) {
							$data['specifications'] = json_decode($data['specifications'], true);
						}
						if (isset($data['advanced_stock_options'])) {
							$data['advanced_stock_options'] = json_decode($data['advanced_stock_options'], true);
						}


						// DISCOUNT GROUPS
						if (isset($data['discounts'])) {
							$data['discounts'] = json_decode($data['discounts'], true);


							$groupsD = [];
							if (!empty($data['discounts'])) {
								foreach($data['discounts'] as $kDG => $vDG) {
									$groupsD = $vDG['groups'];

									if (!empty($groupsD)) {
										foreach($groupsD as $kR => $vR) {
											$groupsD[$kR] = Utils::getIntFromString($vR['id']);
										}
									}
									$data['discounts'][$kDG]['groups'] = $groupsD;

								}

							}

						}

						if (isset($data['groups'])) {
							$data['groups'] = json_decode($data['groups'], true);
							$groups = [];
							$groups = $data['groups'];

							if (!empty($groups)) {
								foreach($groups as $kR => $vR) {
									$groups[$kR] = Utils::getIntFromString($vR['id']);
								}
							}
							$data['groups'] = $groups;
						}

						// Price Groups
						if (isset($data['price_groups'])) {
							$data['price_groups'] = json_decode($data['price_groups'], true);
							/*$groups = [];
							$groups = $data['price_groups'];

							if (!empty($groups)) {
								foreach($groups as $kR => $vR) {
									$groups[$kR] = Utils::getIntFromString($vR['id']);
								}
							}
							$data['price_groups'] = $groups;*/

						} else {
							$data['price_groups'] = [];
						}

						// Point Groups
						if (isset($data['point_groups'])) {
							$data['point_groups'] = json_decode($data['point_groups'], true);
							/*$groups = [];
							$groups = $data['point_groups'];

							if (!empty($groups)) {
								foreach($groups as $kR => $vR) {
									$groups[$kR] = Utils::getIntFromString($vR['id']);
								}
							}
							$data['point_groups'] = $groups;*/
						} else {
							$data['point_groups'] = [];
						}

						// Price Groups
						if (isset($data['price_histories'])) {
							$data['price_histories'] = json_decode($data['price_histories'], true);
							/*$groups = [];
							$groups = $data['price_groups'];

							if (!empty($groups)) {
								foreach($groups as $kR => $vR) {
									$groups[$kR] = Utils::getIntFromString($vR['id']);
								}
							}
							$data['price_groups'] = $groups;*/

						} else {
							$data['price_histories'] = [];
						}


						if (isset($data['related'])) {
							$related = [];
							if ($data['related'] != '') {
								$related = explode("|", $data['related']);
							}
							if (!empty($related)) {
								foreach($related as $kR => $vR) {
									$related[$kR] = Utils::getIntFromString($vR);
								}
							}
							// 5.0.0 change
                            //$data['related'] = implode(',', $related);
                            $relatedToStore = [];
                            if (!empty($related)) {
                                foreach ($related as $kR => $vR) {
                                    $relatedToStore[$kR]['id'] = $vR;
                                    $relatedToStore[$kR]['related_type'] = 2;

                                }
                            }
                            $data['related'] = $relatedToStore;
                        }

						if (isset($data['tags'])) {

							$tags = [];
							if ($data['tags'] != '') {
								$tags = explode("|", $data['tags']);
							}
							if (!empty($tags)) {
								foreach($tags as $kT => $vT) {
									$tags[$kT] = Utils::getIntFromString($vT);
								}
							}
							$data['tags'] = $tags;

						}

						if (isset($data['taglabels'])) {

							$tags = [];
							if ($data['taglabels'] != '') {
								$tags = explode("|", $data['taglabels']);
							}
							if (!empty($tags)) {
								foreach($tags as $kT => $vT) {
									$tags[$kT] = Utils::getIntFromString($vT);
								}
							}
							$data['taglabels'] = $tags;

						}

						if (isset($data['items_parameter'])) {

						    $data['items_parameter'] = json_decode($data['items_parameter'], true);

                            $itemParameters = [];
                            if (!empty($data['items_parameter'])) {
                                foreach($data['items_parameter'] as $kT => $vT) {
                                    if (!empty($vT)) {
                                        foreach($vT as $kT2 => $vT2) {
                                            if (isset($vT2['id']) && (int)$vT2['id'] > 0) {
                                                $itemParameters[$kT][$kT2] = (int)$vT2['id'];
                                            }
                                        }
                                    }
                                }
                            }
                            $data['items_parameter'] = $itemParameters;
                        }

						if (isset($data['additional_download_files'])) {
							$data['additional_download_files'] = json_decode($data['additional_download_files'], true);
						}

						$newId = Product::storeProduct($data, $import_column);
						if ($newId > 0) {
							$productIdChange[$newId] = $data['id'];
						}
					}
				}
			}

			Related::correctProductId($productIdChange);// needed for related when new IDs are created by auto increment
		}
	}
}
