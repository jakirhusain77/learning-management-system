                                @include('emails.includes.header')

                                <tr>
                          <td>
                            <table
                              width="100%"
                              bgcolor="#F8F8F8"
                              border="0"
                              cellspacing="0"
                              cellpadding="0"
                            >
                              <tbody>
                                <tr>
                                  <td width="25" class="em_hide">&nbsp;</td>
                                  <td valign="top" class="em_side_space">
                                    <table
                                      width="100%"
                                      border="0"
                                      cellspacing="0"
                                      cellpadding="0"
                                    >
                                      <tbody>
                                        <tr>
                                          <td
                                            height="25"
                                            style="
                                              line-height: 1px;
                                              font-size: 1px;
                                            "
                                          >
                                            &nbsp;
                                          </td>
                                        </tr>

                                        <tr>
                                          <td
                                            class="em_dark_grey_txt"
                                            style="
                                              font-size: 20px;
                                              color: #000000;
                                              font-weight: 700;
                                              font-family: 'Roboto', sans-serif;
                                            "
                                          >
                                            Dear <?php echo $student['full_name']; ?>,
                                          </td>
                                        </tr>
                                        <tr>
                                          <td
                                            height="12"
                                            style="
                                              line-height: 1px;
                                              font-size: 1px;
                                            "
                                          >
                                            &nbsp;
                                          </td>
                                        </tr>

                                        <tr>
                                          <td
                                            class="nopad"
                                            style="
                                              font-family: 'Roboto', sans-serif;
                                              font-size: 14px;
                                              color: #333333;
                                              line-height: 24px;
                                              font-weight: 400;
                                              margin: 0;
                                              padding: 0;
                                            "
                                          >
                                            This is to inform you that your
                                            access to the following courses, packages, and bootcamps has been deactivated. You will no longer have access to your courses, attend classes, or use all the platform features as before.
                                            Below are the details for your reference:
                                            <ul>
                                                @foreach($studentData['enrollment_types'] as $index => $type)
                                                    <li>
                                                        <strong>{{ $type }}:</strong>
                                                        {{ $studentData['enrollment_names'][$index] }}
                                                    </li>
                                                @endforeach
                                            </ul>
                                          </td>
                                        </tr>

                                        <tr>
                                          <td
                                            height="12"
                                            style="
                                              line-height: 1px;
                                              font-size: 1px;
                                            "
                                          >
                                            &nbsp;
                                          </td>
                                        </tr>
                                        <tr>
                                          <td
                                            class="nopad"
                                            style="
                                              font-family: 'Roboto', sans-serif;
                                              font-size: 14px;
                                              color: #333333;
                                              line-height: 24px;
                                              font-weight: 400;
                                              margin: 0;
                                              padding: 0;
                                            "
                                          >
                                            If you have any questions regarding
                                            this deactivation please reach out
                                            to us at
                                            <strong
                                              ><a
                                                href="mailto:support@lawsikho.in"
                                                >support@lawsikho.in</a
                                              >
                                              or
                                              <a href="tel:+918047486192"
                                                >+91 80474 86192</a
                                              ></strong
                                            >
                                          </td>
                                        </tr>
                                        <tr>
                                          <td
                                            height="25"
                                            style="
                                              line-height: 1px;
                                              font-size: 1px;
                                            "
                                          >
                                            &nbsp;
                                          </td>
                                        </tr>
                                        <tr>
                                          <td
                                            class="nopad"
                                            style="
                                              font-family: 'Roboto', sans-serif;
                                              font-size: 14px;
                                              color: #333333;
                                              line-height: 24px;
                                              font-weight: 400;
                                              margin: 0;
                                              padding: 0;
                                            "
                                          >
                                            <strong>Regards,</strong>
                                            <br />
                                            Team LawSikho
                                          </td>
                                        </tr>
                                        <tr>
                                          <td
                                            height="25"
                                            style="
                                              line-height: 1px;
                                              font-size: 1px;
                                            "
                                          >
                                            &nbsp;
                                          </td>
                                        </tr>
                                      </tbody>
                                    </table>
                                  </td>

                                  <td width="50" class="em_hide">&nbsp;</td>
                                </tr>
                              </tbody>
                            </table>
                          </td>
                        </tr>

                                            <!-- <tr>
                                                <td>
                                                    <table bgcolor="#070707" width="100%" border="0" cellspacing="0" cellpadding="0">
                                                        <tbody>
                                                            <tr>
                                                                <td width="50" class="em_hide">&nbsp;</td>
                                                                <td valign="top" class="em_side_space">
                                                                    <table width="100%" border="0" cellspacing="0" cellpadding="0">

                                                                        <tbody>
                                                                            <tr>
                                                                                <td height="30" style="line-height:1px;font-size:1px;">
                                                                                    &nbsp;
                                                                                </td>
                                                                            </tr>
                                                                            <tr>
                                                                                <td class="em_dark_grey_txt" style="font-family:'Poppins', Avenir, Arial, sans-serif;font-size:25px;text-align:center;color:#ffffff;line-height:23px;text-transform:none;font-weight:700;">
                                                                                    Get in touch
                                                                                </td>
                                                                            </tr>
                                                                            <tr>
                                                                                <td height="10" style="line-height:1px;font-size:1px;">
                                                                                    &nbsp;
                                                                                </td>
                                                                            </tr>
                                                                            <tr>
                                                                                <td class="em_grey_txt" style="font-family:'Open Sans', Avenir, Arial, sans-serif;font-size:14px;text-align:center;color:#B8B8B8;line-height:24px;">
                                                                                    We are always happy to hear from you
                                                                                    – a set of questions, or
                                                                                    feedback.
                                                                                    <br>
                                                                                    <a target="_blank" style="text-decoration:none;color:#EC1C24;" href="https://lawsikho.com/">lawsikho.com</a>
                                                                                    |
                                                                                    <a target="_blank" style="text-decoration:none;color:#EC1C24;" href="mailto:support@lawsikho.in">support@lawsikho.in
                                                                                    </a> | <a target="_blank" style="text-decoration:none;color:#EC1C24;" href="tel:+91 98186 78383">+91 98186 78383
                                                                                    </a>


                                                                                </td>
                                                                            </tr>
                                                                            <tr>
                                                                                <td height="20" style="line-height:1px;font-size:1px;">
                                                                                    &nbsp;
                                                                                </td>
                                                                            </tr>


                                                                            <tr>
                                                                                <td height="25" style="line-height:1px;font-size:1px;">
                                                                                    &nbsp;
                                                                                </td>
                                                                            </tr>

                                                                        </tbody>
                                                                    </table>
                                                                </td>
                                                                <td width="50" class="em_hide">&nbsp;</td>
                                                            </tr>
                                                        </tbody>
                                                    </table>
                                                </td>
                                            </tr>


                                            <tr>
                                                <td bgcolor="#EC1C24" style="border-radius:0px 0px 5px 5px;">
                                                    <table width="100%" border="0" cellspacing="0" cellpadding="0">
                                                        <tbody>
                                                            <tr>
                                                                <td width="30" class="em_hide">&nbsp;</td>
                                                                <td valign="top" class="em_side_space">
                                                                    <table width="100%" border="0" cellspacing="0" cellpadding="0">

                                                                        <tbody>
                                                                            <tr>
                                                                                <td height="10" style="line-height:1px;font-size:1px;">
                                                                                    &nbsp;
                                                                                </td>
                                                                            </tr>

                                                                            <tr>
                                                                                <td class="em_grey_txt" style="font-family:'Open Sans', Avenir, Arial, sans-serif;font-size:14px;text-align:center;color:#ffffff;line-height:24px;">

                                                                                    © <?= date('Y') ?> Addictive Learning Technologies Limited.
                                                                                    All rights reserved.

                                                                                </td>
                                                                            </tr>
                                                                            <tr>
                                                                                <td height="10" style="line-height:1px;font-size:1px;">
                                                                                    &nbsp;
                                                                                </td>
                                                                            </tr>

                                                                        </tbody>
                                                                    </table>
                                                                </td>
                                                                <td width="30" class="em_hide">&nbsp;</td>
                                                            </tr>
                                                        </tbody>
                                                    </table>
                                                </td>
                                            </tr> -->

                                            @include('emails.includes.footer')

                                        </tbody>
                                    </table>
                                </td>
                            </tr>


                            <tr>
                                <td height="10" style="line-height:1px;font-size:1px;">&nbsp;</td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
        </tbody>
    </table>

    <div style="display:none; white-space:nowrap; font:20px courier; color:#ffffff; background-color:#ffffff;">- - - - -
        - - - - - - - - - - - - - - - - - -
    </div>


</body>

</html>
