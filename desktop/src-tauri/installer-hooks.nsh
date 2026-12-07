!macro NSIS_HOOK_PREINSTALL
  StrCpy $NoShortcutMode 1
  StrCpy $0 $INSTDIR 3
  StrCmp $0 "D:\" ccgen_path_ok
  MessageBox MB_ICONSTOP "Install CCGen on drive D, for example D:\CCGen."
  Abort
  ccgen_path_ok:
!macroend

!macro NSIS_HOOK_PREFINISHPAGE
  !undef MUI_FINISHPAGE_SHOWREADME
  !undef MUI_FINISHPAGE_SHOWREADME_TEXT
  !undef MUI_FINISHPAGE_SHOWREADME_FUNCTION
!macroend