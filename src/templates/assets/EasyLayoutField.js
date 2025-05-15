class EasyLayoutInput {
  constructor(container, config) {
    this.container = container;
    this.config    = config;
  }

  openCreateEditor(typeId) {
    console.log('ownerId:', this.config.ownerId);
    //Craft.createElementEditor('craft\\elements\\Entry', {
    //  siteId:   this.config.siteId,
    //  ownerId:  this.config.ownerId,
    //  fieldId:  this.config.fieldId,
    //  typeId:   3,
    //  onSave:   (resp) => {
    //    console.log("hello world");
    //  },
    //});
  }
}

window.EasyLayoutInput = EasyLayoutInput;
