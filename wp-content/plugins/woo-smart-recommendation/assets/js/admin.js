jQuery(function($){
  if($.fn.selectWoo){$('.wsr-select2').selectWoo({width:'100%',closeOnSelect:false});}
  $('.wsr-range').on('input change',function(){$(this).siblings('output').text(this.value)});
  function contextToggle(){const v=$('[name="context"]').val()||'product';$('.wsr-context-product').toggle(v==='product');$('.wsr-context-post').toggle(v==='post');}
  $(document).on('change','[name="context"]',contextToggle);contextToggle();
  $('.wsr-color-field input[type=color]').on('input change',function(){$(this).siblings('code').text(this.value)});
  function preview(){
    const get=n=>$('[name="'+n+'"]').val();
    const card=$('.wsr-preview-card'),badge=$('.wsr-preview-badge'),price=$('.wsr-preview-body em'),btn=$('.wsr-preview-body button');
    card.css({background:get('display[background]')||'#fff',borderColor:get('display[border_color]')||'#ececec',borderRadius:(get('display[card_radius]')||12)+'px'});
    badge.css({background:get('display[badge_bg]')||'#f38bb3',color:get('display[badge_text]')||'#fff'});
    price.css('color',get('display[price_color]')||'#ff5f8f');btn.css({background:get('display[accent]')||'#111',borderRadius:(get('display[button_radius]')||8)+'px'});
  }
  $(document).on('input change','[name^="display["]',preview);preview();

  $(document).on('click','.wsr-apply-minimal',function(){
    $('[name="display[card_style]"]').val('minimal').trigger('change');
    $('[name="display[image_ratio]"]').val('1/1').trigger('change');
    $('[name="display[image_fit]"]').val('contain').trigger('change');
    $('[name="display[desktop]"]').val(5).trigger('input');
    $('[name="display[tablet]"]').val(3).trigger('input');
    $('[name="display[mobile]"]').val(2).trigger('input');
    $('[name="display[show_button]"]').prop('checked',false);
    $('[name="display[show_brand]"]').prop('checked',false);
    $('[name="display[show_rating]"]').prop('checked',false);
    $('[name="display[show_discount]"]').prop('checked',true);
    $('[name="display[show_stock]"]').prop('checked',false);
    $('[name="display[card_radius]"]').val(12).trigger('input');
    $('[name="display[gap]"]').val(18).trigger('input');
    $('[name="display[badge_bg]"]').val('#f38bb3').trigger('input');
    $('[name="display[badge_text]"]').val('#ffffff').trigger('input');
    $('[name="display[price_color]"]').val('#ff5f8f').trigger('input');
    $('[name="display[border_color]"]').val('#ececec').trigger('input');
    preview();
  });
});
