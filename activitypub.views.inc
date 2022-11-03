<?php

/**
 * @file
 * Provide views data for comment.module.
 */

/**                                    
 * Implements hook_views_data_alter().
 */                                           
function activitypub_views_data_alter(&$data) {
 /** Gets the Related create activities from nid**/                            
  $data['node_field_data']['apid'] = [ 
    'relationship' => [           
      'title' => t('Related activities'),     
      'label' => t('Activitypub'),        
      'help' => t('Join activities by nid.'),
      'base' => 'activitypub_activity',
      'base field' => 'entity_id',             
      'entity_type' => 'activitypub_activity',
      'group' => t('Activitypub activity item'),
      'relationship field' => 'nid',      
      'id' => 'standard',
      'extra' => [
        0 => ['field' => 'entity_type_id', 
        'operator' => '=',                           
        'value' => 'node',                
        ]              
      ]                                    
    ],                        
  ];
}

