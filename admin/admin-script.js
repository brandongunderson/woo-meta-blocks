/* global jQuery */
;(($) => {
  // Declare variables before using them
  const ajaxurl = window.ajaxurl
  const wcMetaShortcodes = window.wcMetaShortcodes

  // Tab switching
  $(".nav-tab").on("click", function (e) {
    e.preventDefault()
    $(".nav-tab").removeClass("nav-tab-active")
    $(".tab-content").removeClass("active")
    $(this).addClass("nav-tab-active")
    var target = $(this).attr("href")
    $(target).addClass("active")
  })

  // Copy to clipboard functionality
  $(".copy-btn").on("click", function () {
    var text = $(this).data("clipboard")
    var $btn = $(this)
    var $temp = $("<textarea>")
    $("body").append($temp)
    $temp.val(text).select()

    try {
      document.execCommand("copy")
      var originalText = $btn.text()
      $btn.text("Copied!").addClass("copied")
      setTimeout(() => {
        $btn.text(originalText).removeClass("copied")
      }, 2000)
    } catch (err) {
      console.error("Failed to copy:", err)
    }

    $temp.remove()
  })

  // Dynamic field loading based on field type selection
  $("#field-type").on("change", function () {
    const fieldType = $(this).val()
    const $fieldName = $("#field-name")
    const $fieldNameRow = $("#field-name-row")
    const $lineageRow = $("#lineage-attributes-row")

    if (fieldType === "lineage") {
      $fieldNameRow.hide()
      $lineageRow.show()
      $fieldName.prop("required", false)
    } else {
      $fieldNameRow.show()
      $lineageRow.hide()
      $fieldName.prop("required", true)

      if (!fieldType) {
        $fieldName.html('<option value="">Select field type first...</option>').prop("disabled", true)
        return
      }

      $fieldName.prop("disabled", true).html('<option value="">Loading...</option>')

      $.ajax({
        url: ajaxurl,
        type: "POST",
        data: {
          action: "wc_meta_get_fields",
          field_type: fieldType,
          nonce: wcMetaShortcodes.nonce,
        },
        success: (response) => {
          if (response.success) {
            let options = '<option value="">Select a field...</option>'
            response.data.forEach((field) => {
              options += `<option value="${field.value}">${field.label}</option>`
            })
            $fieldName.html(options).prop("disabled", false)
          } else {
            $fieldName.html('<option value="">Error loading fields</option>')
          }
        },
        error: () => {
          $fieldName.html('<option value="">Error loading fields</option>')
        },
      })
    }
  })

  $(document).on("change", ".lineage-field-type", function () {
    const $row = $(this).closest(".lineage-attribute-row")
    const $fieldName = $row.find(".lineage-field-name")
    const fieldType = $(this).val()

    if (!fieldType) {
      $fieldName.html('<option value="">Select field type first...</option>').prop("disabled", true)
      return
    }

    $fieldName.prop("disabled", true).html('<option value="">Loading...</option>')

    $.ajax({
      url: ajaxurl,
      type: "POST",
      data: {
        action: "wc_meta_get_fields",
        field_type: fieldType,
        nonce: wcMetaShortcodes.nonce,
      },
      success: (response) => {
        if (response.success) {
          let options = '<option value="">Select a field...</option>'
          response.data.forEach((field) => {
            options += `<option value="${field.value}">${field.label}</option>`
          })
          $fieldName.html(options).prop("disabled", false)
        } else {
          $fieldName.html('<option value="">Error loading fields</option>')
        }
      },
      error: () => {
        $fieldName.html('<option value="">Error loading fields</option>')
      },
    })
  })

  $(document).on("click", "#add-lineage-attribute", () => {
    const $container = $("#lineage-attributes-container")

    const $newRow = $(`
      <div class="lineage-attribute-row" style="margin-bottom: 15px; padding: 15px; border: 1px solid #ddd; border-radius: 4px;">
        <div style="margin-bottom: 10px;">
          <label style="display: block; margin-bottom: 5px; font-weight: 600;">Field Type:</label>
          <select class="lineage-field-type" style="width: 100%;">
            <option value="">Select field type...</option>
            <option value="meta">Product Meta</option>
            <option value="attribute">Product Attribute</option>
          </select>
        </div>
        <div style="margin-bottom: 10px;">
          <label style="display: block; margin-bottom: 5px; font-weight: 600;">Field Name:</label>
          <select class="lineage-field-name" style="width: 100%;" disabled>
            <option value="">Select field type first...</option>
          </select>
        </div>
        <button type="button" class="button remove-lineage-attribute">Remove</button>
      </div>
    `)

    $container.append($newRow)

    // Show remove button on all rows when there's more than one
    if ($container.find(".lineage-attribute-row").length > 1) {
      $container.find(".remove-lineage-attribute").show()
    }
  })

  $(document).on("click", ".remove-lineage-attribute", function () {
    const $container = $("#lineage-attributes-container")
    $(this).closest(".lineage-attribute-row").remove()

    // Hide remove button if only one row remains
    if ($container.find(".lineage-attribute-row").length === 1) {
      $container.find(".remove-lineage-attribute").hide()
    }
  })

  // Form submission handler for creating displays
  $("#create-display-form").on("submit", (e) => {
    e.preventDefault()

    const editId = $("#create-display-form").data("edit-id")
    const isEditing = editId !== undefined && editId >= 0

    let lineageAttributes = ""
    if ($("#field-type").val() === "lineage") {
      const attributes = []
      $(".lineage-attribute-row").each(function () {
        const fieldType = $(this).find(".lineage-field-type").val()
        const fieldName = $(this).find(".lineage-field-name").val()
        if (fieldType && fieldName) {
          attributes.push(fieldType + ":" + fieldName)
        }
      })
      lineageAttributes = attributes.join(",")

      console.log("[v0] Lineage attributes being saved:", lineageAttributes)

      if (!lineageAttributes) {
        alert("Please select at least one field for lineage display.")
        return
      }
    }

    const formData = {
      action: "wc_meta_save_display",
      nonce: wcMetaShortcodes.nonce,
      display_name: $("#display-name").val(),
      field_type: $("#field-type").val(),
      field_name: $("#field-name").val(),
      lineage_attributes: lineageAttributes,
      display_location: $("#display-location").val(),
      before_text: $("#before-text").val(),
      after_text: $("#after-text").val(),
      default_value: $("#default-value").val(),
      css_class: $("#css-class").val(),
      priority: $("#priority").val(),
    }

    if (isEditing) {
      formData.display_id = editId
    }

    console.log("[v0] Submitting form data:", formData)

    $.ajax({
      url: ajaxurl,
      type: "POST",
      data: formData,
      success: (response) => {
        const $message = $("#form-message")

        if (response.success) {
          $message
            .removeClass("notice-error")
            .addClass("notice-success")
            .html("<p>" + response.data + "</p>")
            .show()

          $("#create-display-form")[0].reset()
          $("#create-display-form").removeData("edit-id")
          $("#create-display-form button[type=submit]").text("Create Display")
          $("#field-name").html('<option value="">Select field type first...</option>').prop("disabled", true)
          $("#field-name-row").show()
          $("#lineage-attributes-row").hide()

          setTimeout(() => {
            location.reload()
          }, 1500)
        } else {
          $message
            .removeClass("notice-success")
            .addClass("notice-error")
            .html("<p>Error: " + response.data + "</p>")
            .show()
        }

        setTimeout(() => {
          $message.fadeOut()
        }, 5000)
      },
      error: () => {
        $("#form-message")
          .removeClass("notice-success")
          .addClass("notice-error")
          .html("<p>An error occurred. Please try again.</p>")
          .show()
      },
    })
  })

  // Delete display handler
  $(document).on("click", ".delete-display", function () {
    if (!confirm("Are you sure you want to delete this display?")) {
      return
    }

    const displayId = $(this).data("id")
    const $row = $(this).closest("tr")

    $.ajax({
      url: ajaxurl,
      type: "POST",
      data: {
        action: "wc_meta_delete_display",
        display_id: displayId,
        nonce: wcMetaShortcodes.nonce,
      },
      success: (response) => {
        if (response.success) {
          $row.fadeOut(300, function () {
            $(this).remove()

            if ($("#displays-list tbody tr").length === 0) {
              location.reload()
            }
          })
        } else {
          alert("Error: " + response.data)
        }
      },
      error: () => {
        alert("An error occurred. Please try again.")
      },
    })
  })

  // Edit display handler
  $(document).on("click", ".edit-display", function () {
    const displayId = $(this).data("id")
    const display = $(this).data("display")

    console.log("[v0] Editing display:", display)

    // Populate form fields
    $("#display-name").val(display.display_name)
    $("#field-type").val(display.field_type).trigger("change")
    $("#display-location").val(display.display_location)
    $("#before-text").val(display.before_text)
    $("#after-text").val(display.after_text)
    $("#default-value").val(display.default_value)
    $("#css-class").val(display.css_class)
    $("#priority").val(display.priority)

    // Handle lineage fields
    if (display.field_type === "lineage" && display.lineage_attributes) {
      const $container = $("#lineage-attributes-container")
      $container.empty()

      const fieldSpecs = display.lineage_attributes.split(",")
      fieldSpecs.forEach((spec, index) => {
        const parts = spec.split(":")
        if (parts.length === 2) {
          const fieldType = parts[0]
          const fieldName = parts[1]

          const $newRow = $(`
            <div class="lineage-attribute-row" style="margin-bottom: 15px; padding: 15px; border: 1px solid #ddd; border-radius: 4px;">
              <div style="margin-bottom: 10px;">
                <label style="display: block; margin-bottom: 5px; font-weight: 600;">Field Type:</label>
                <select class="lineage-field-type" style="width: 100%;">
                  <option value="">Select field type...</option>
                  <option value="meta" ${fieldType === "meta" ? "selected" : ""}>Product Meta</option>
                  <option value="attribute" ${fieldType === "attribute" ? "selected" : ""}>Product Attribute</option>
                </select>
              </div>
              <div style="margin-bottom: 10px;">
                <label style="display: block; margin-bottom: 5px; font-weight: 600;">Field Name:</label>
                <select class="lineage-field-name" style="width: 100%;" data-selected="${fieldName}">
                  <option value="">Loading...</option>
                </select>
              </div>
              <button type="button" class="button remove-lineage-attribute" style="${index === 0 && fieldSpecs.length === 1 ? "display: none;" : ""}">Remove</button>
            </div>
          `)

          $container.append($newRow)

          // Load field options for this row
          const $row = $newRow
          const $fieldNameSelect = $row.find(".lineage-field-name")

          $.ajax({
            url: ajaxurl,
            type: "POST",
            data: {
              action: "wc_meta_get_fields",
              field_type: fieldType,
              nonce: wcMetaShortcodes.nonce,
            },
            success: (response) => {
              if (response.success) {
                let options = '<option value="">Select a field...</option>'
                response.data.forEach((field) => {
                  const selected = field.value === fieldName ? "selected" : ""
                  options += `<option value="${field.value}" ${selected}>${field.label}</option>`
                })
                $fieldNameSelect.html(options).prop("disabled", false)
              }
            },
          })
        }
      })
    } else {
      // For non-lineage fields, wait for field type change to load options, then set value
      setTimeout(() => {
        $("#field-name").val(display.field_name)
      }, 500)
    }

    // Add display ID to form for update
    $("#create-display-form").data("edit-id", displayId)

    // Change button text
    $("#create-display-form button[type=submit]").text("Update Display")

    // Scroll to form
    $("html, body").animate(
      {
        scrollTop: $("#create-display").offset().top - 50,
      },
      500,
    )

    // Switch to create display tab
    $('.nav-tab[href="#create-display"]').click()
  })
})(window.jQuery)
